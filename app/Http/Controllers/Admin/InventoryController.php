<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Record;
use App\Services\Accounting;
use App\Support\Perm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Purchase / Sale / Issue with line items. Stock updates automatically. */
class InventoryController extends Controller
{
    protected array $cfg = [
        'purchases' => ['title' => 'Purchase', 'items' => 'purchase_items', 'fk' => 'purchase_id', 'sign' => 1, 'prefix' => 'PUR-'],
        'sales' => ['title' => 'Sale', 'items' => 'sale_items', 'fk' => 'sale_id', 'sign' => -1, 'prefix' => 'SAL-INV-'],
        'issues' => ['title' => 'Issue', 'items' => 'issue_items', 'fk' => 'issue_id', 'sign' => -1, 'prefix' => null],
    ];

    protected function guard(Request $request, string $type, string $action = 'view'): array
    {
        abort_unless(Perm::allows($request->user(), $type, $action), 403);
        return $this->cfg[$type];
    }

    public function index(Request $request, string $type)
    {
        $c = $this->guard($request, $type);
        $q = Record::for($type)->orderByDesc('id');
        if ($request->filled('from')) {
            $q->whereDate('date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $q->whereDate('date', '<=', $request->to);
        }
        $rows = $q->paginate(25)->withQueryString();
        $party = match ($type) {
            'purchases' => options('suppliers'), 'sales' => options('customers'), default => [],
        };
        $emp = $type === 'issues' ? options('employees') : [];
        $stu = $type === 'issues' ? options('students') : [];
        $lowStock = Product::whereColumn('stock', '<=', 'alert_qty')->where('alert_qty', '>', 0)->get();
        return view('admin.inventory.index', compact('rows', 'type', 'c', 'party', 'emp', 'stu', 'lowStock'));
    }

    public function create(Request $request, string $type)
    {
        $c = $this->guard($request, $type, 'create');
        $products = Product::orderBy('name')->get(['id', 'name', 'code', 'purchase_price', 'sale_price', 'stock']);
        $suppliers = options('suppliers');
        $customers = options('customers');
        $stores = options('stores');
        return view('admin.inventory.form', compact('type', 'c', 'products', 'suppliers', 'customers', 'stores'));
    }

    public function store(Request $request, string $type)
    {
        $c = $this->guard($request, $type, 'create');
        $ex = fn ($t) => Rule::exists($t, 'id')->where('institute_id', tid());
        $rules = [
            'date' => 'required|date', 'note' => 'nullable|string|max:255',
            'items' => 'required|array|min:1', 'items.*.product_id' => ['required', $ex('products')], 'items.*.qty' => 'required|numeric|min:0.01',
        ];
        if ($type === 'purchases') {
            $rules += ['supplier_id' => ['nullable', $ex('suppliers')], 'store_id' => ['nullable', $ex('stores')], 'paid' => 'nullable|numeric|min:0', 'items.*.price' => 'required|numeric|min:0'];
        } elseif ($type === 'sales') {
            $rules += ['customer_id' => ['nullable', $ex('customers')], 'paid' => 'nullable|numeric|min:0', 'items.*.price' => 'required|numeric|min:0'];
        } else {
            $rules += ['issue_to' => 'required|in:employee,student', 'employee_id' => ['nullable', 'required_if:issue_to,employee', $ex('employees')], 'student_id' => ['nullable', 'required_if:issue_to,student', $ex('students')], 'return_date' => 'nullable|date'];
        }
        $data = $request->validate($rules);
        try {
            DB::transaction(function () use ($data, $type, $c) {
                $total = 0;
                if ($c['sign'] < 0) {
                    foreach (collect($data['items'])->groupBy('product_id') as $pid => $items) {
                        $p = Product::lockForUpdate()->findOrFail($pid);
                        if ((float) $p->stock < $items->sum('qty')) {
                            throw new \RuntimeException(__('Not enough stock for :p (available :s).', ['p' => $p->name, 's' => (float) $p->stock]));
                        }
                    }
                }
                $head = collect($data)->except('items')->all();
                if ($c['prefix']) {
                    $head['invoice_no'] = next_number($type, 'invoice_no', $c['prefix']);
                }
                $doc = Record::make($type)->fill($head);
                $doc->save();
                foreach ($data['items'] as $it) {
                    $row = ['product_id' => $it['product_id'], 'qty' => $it['qty'], $c['fk'] => $doc->id];
                    if ($type !== 'issues') {
                        $row['price'] = $it['price'];
                        $row['total'] = round($it['qty'] * $it['price'], 2);
                        $total += $row['total'];
                    }
                    Record::make($c['items'])->fill($row)->save();
                    Product::whereKey($it['product_id'])->increment('stock', $c['sign'] * (float) $it['qty']);
                    if ($type === 'purchases') {
                        Product::whereKey($it['product_id'])->update(['purchase_price' => $it['price']]);
                    }
                }
                if ($type !== 'issues') {
                    $doc->forceFill(['total' => $total, 'paid' => min($total, (float) ($data['paid'] ?? $total))])->save();
                    if ($doc->paid > 0) {
                        Accounting::post($type === 'purchases' ? 'expense' : 'deposit', (float) $doc->paid, $type === 'purchases' ? 'Inventory Purchase' : 'Inventory Sale', $type, $doc->id, null, $doc->date, null, null, $doc->invoice_no);
                    }
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect(t_url('inventory/'.$type))->with('success', __(':item saved successfully.', ['item' => __($c['title'])]));
    }

    public function show(Request $request, string $type, $id)
    {
        $c = $this->guard($request, $type);
        $doc = Record::for($type)->findOrFail($id);
        $items = Record::for($c['items'])->where($c['fk'], $doc->id)->get();
        $products = Product::whereIn('id', $items->pluck('product_id'))->pluck('name', 'id');
        $party = match ($type) {
            'purchases' => $doc->supplier_id ? Record::for('suppliers')->find($doc->supplier_id)?->name : null,
            'sales' => $doc->customer_id ? Record::for('customers')->find($doc->customer_id)?->name : null,
            default => $doc->employee_id ? Record::for('employees')->find($doc->employee_id)?->name : Record::for('students')->find($doc->student_id)?->name,
        };
        return view('admin.inventory.show', compact('doc', 'items', 'products', 'type', 'c', 'party'));
    }

    public function destroy(Request $request, string $type, $id)
    {
        $c = $this->guard($request, $type, 'delete');
        $doc = Record::for($type)->findOrFail($id);
        try {
            DB::transaction(function () use ($doc, $c, $type) {
                foreach (Record::for($c['items'])->where($c['fk'], $doc->id)->get() as $it) {
                    if ($c['sign'] > 0 && (float) Product::find($it->product_id)?->stock < (float) $it->qty) {
                        throw new \RuntimeException(__('Stock already used; cannot delete this purchase.'));
                    }
                    Product::whereKey($it->product_id)->decrement('stock', $c['sign'] * (float) $it->qty);
                    $it->delete();
                }
                Accounting::removeSource($type, $doc->id);
                $doc->delete();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', __('Deleted successfully.'));
    }
}
