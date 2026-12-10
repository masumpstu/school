<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeType;
use App\Models\Student;
use App\Services\Fees;
use App\Services\Sms;
use App\Support\StudentQuery;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeController extends Controller
{
    public function invoices(Request $request)
    {
        $q = FeeInvoice::with('student', 'enrollment.schoolClass', 'enrollment.section')
            ->when($request->filled('month'), fn ($w) => $w->where('month', $request->month))
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status))
            ->when($request->filled('branch_id'), fn ($w) => $w->where('branch_id', $request->branch_id))
            ->when($request->filled('school_class_id'), fn ($w) => $w->whereHas('enrollment', fn ($e) => $e->where('school_class_id', $request->school_class_id)))
            ->when($request->filled('q'), fn ($w) => $w->where(fn ($x) => $x->where('invoice_no', 'like', '%'.$request->q.'%')->orWhereHas('student', fn ($s) => $s->where('name', 'like', '%'.$request->q.'%')->orWhere('sid', $request->q))))
            ->orderByDesc('id');
        if ($request->filled('export')) {
            $rows = $q->limit(10000)->get();
            $head = [__('Invoice'), __('Student ID'), __('Student'), __('Class'), __('Title'), __('Total'), __('Discount'), __('Fine'), __('Paid'), __('Due'), __('Status')];
            $data = $rows->map(fn ($i) => [$i->invoice_no, $i->student?->sid, $i->student?->name, $i->enrollment?->label(), $i->title, (float) $i->total, (float) $i->discount, (float) $i->fine, (float) $i->paid, (float) $i->due, __(ucfirst($i->status))])->all();
            return $request->export === 'excel' ? Xlsx::download('invoices.xlsx', $head, $data) : view('admin.students.print', compact('head', 'data'));
        }
        $totals = (clone $q)->reorder()->selectRaw('sum(total) as total, sum(paid) as paid, sum(due) as due')->first();
        $invoices = $q->paginate(25)->withQueryString();
        $opt = StudentQuery::filterOptions();
        $feeTypes = FeeType::orderBy('id')->get();
        return view('admin.fees.invoices', compact('invoices', 'opt', 'feeTypes', 'totals'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
            'academic_session_id' => ['nullable', Rule::exists('academic_sessions', 'id')->where('institute_id', tid())],
            'fee_type_ids' => 'required|array|min:1',
            'fee_type_ids.*' => [Rule::exists('fee_types', 'id')->where('institute_id', tid())],
            'due_date' => 'nullable|date',
        ]);
        $students = StudentQuery::make($request)->where('students.status', 'active')->get();
        $n = Fees::generate($students, $data['month'], $data['fee_type_ids'], $data['due_date'] ?? null, $request->boolean('transport'), $request->boolean('hostel'));
        activity('Generated invoices', $data['month'].' ('.$n.')');
        return back()->with('success', __(':n invoices generated for :m.', ['n' => $n, 'm' => month_label($data['month'])]));
    }

    public function customInvoice(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('institute_id', tid())],
            'title' => 'required|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.title' => 'required|string|max:255',
            'items.*.amount' => 'required|numeric|min:0.01',
            'due_date' => 'nullable|date',
        ]);
        $s = Student::with('enrollment')->findOrFail($data['student_id']);
        $total = collect($data['items'])->sum('amount');
        $inv = FeeInvoice::create([
            'invoice_no' => next_number('fee_invoices', 'invoice_no', 'INV-'), 'student_id' => $s->id, 'enrollment_id' => $s->enrollment?->id,
            'branch_id' => $s->enrollment?->branch_id, 'academic_session_id' => $s->enrollment?->academic_session_id, 'month' => now()->format('Y-m'),
            'title' => $data['title'], 'total' => $total, 'due' => $total, 'status' => 'unpaid', 'due_date' => $data['due_date'] ?? null,
        ]);
        foreach ($data['items'] as $it) {
            $inv->items()->create(['title' => $it['title'], 'amount' => $it['amount']]);
        }
        return back()->with('success', __('Invoice :no created.', ['no' => $inv->invoice_no]));
    }

    public function destroyInvoice($id)
    {
        $inv = FeeInvoice::findOrFail($id);
        if ((float) $inv->paid > 0) {
            return back()->with('error', __('Paid invoice cannot be deleted. Delete the payment first.'));
        }
        $inv->items()->delete();
        $inv->delete();
        return back()->with('success', __('Deleted successfully.'));
    }

    public function collect(Request $request)
    {
        $student = $request->filled('student_id') ? Student::with('guardian', 'enrollment.schoolClass', 'enrollment.section')->find($request->student_id) : null;
        $invoices = $student ? FeeInvoice::with('items')->where('student_id', $student->id)->where('due', '>', 0)->orderBy('month')->orderBy('id')->get() : collect();
        $accounts = options('accounts');
        $recent = $student ? FeePayment::where('student_id', $student->id)->orderByDesc('id')->limit(5)->get() : collect();
        return view('admin.fees.collect', compact('student', 'invoices', 'accounts', 'recent'));
    }

    public function collectStore(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('institute_id', tid())],
            'pay' => 'required|array',
            'pay.*' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'fine' => 'nullable|numeric|min:0',
            'method' => 'required|in:cash,bkash,nagad,rocket,bank,card',
            'account_id' => ['nullable', Rule::exists('accounts', 'id')->where('institute_id', tid())],
            'reference' => 'nullable|string|max:100',
            'paid_at' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);
        $student = Student::with('enrollment', 'guardian')->findOrFail($data['student_id']);
        try {
            $payment = Fees::collect($student, array_filter($data['pay'], fn ($v) => $v !== null), $data);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($request->boolean('send_sms') && ($phone = $student->guardian?->primaryPhone() ?: $student->phone)) {
            Sms::queue([['phone' => $phone, 'name' => $student->name, 'message' => Sms::fill(__('Dear Parent, Tk :amount received for :name. Receipt :no. Due: Tk :due. - {institute}', [
                'amount' => number_format($payment->amount, 2), 'name' => $student->name, 'no' => $payment->receipt_no, 'due' => number_format($student->totalDue(), 2),
            ]), [])]], null, 'fee_receipt');
        }
        activity('Fee collected', $payment->receipt_no);
        return redirect(t_url('fees/receipt/'.$payment->id))->with('success', __('Payment collected successfully.'));
    }

    public function payments(Request $request)
    {
        $q = FeePayment::with('student', 'branch', 'collector')
            ->when($request->filled('from'), fn ($w) => $w->whereDate('paid_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('paid_at', '<=', $request->to))
            ->when($request->filled('method'), fn ($w) => $w->where('method', $request->method))
            ->when($request->filled('branch_id'), fn ($w) => $w->where('branch_id', $request->branch_id))
            ->when($request->filled('q'), fn ($w) => $w->where(fn ($x) => $x->where('receipt_no', 'like', '%'.$request->q.'%')->orWhereHas('student', fn ($s) => $s->where('name', 'like', '%'.$request->q.'%')->orWhere('sid', $request->q))))
            ->orderByDesc('id');
        if ($request->filled('export')) {
            $rows = $q->limit(10000)->get();
            $head = [__('Receipt No'), __('Date'), __('Student ID'), __('Student'), __('Branch'), __('Method'), __('Discount'), __('Fine'), __('Amount'), __('Collected By')];
            $data = $rows->map(fn ($p) => [$p->receipt_no, $p->paid_at, $p->student?->sid, $p->student?->name, $p->branch?->name, __(ucfirst($p->method)), (float) $p->discount, (float) $p->fine, (float) $p->amount, $p->collector?->name])->all();
            return $request->export === 'excel' ? Xlsx::download('payments.xlsx', $head, $data) : view('admin.students.print', compact('head', 'data'));
        }
        $total = (clone $q)->reorder()->sum('amount');
        $payments = $q->paginate(25)->withQueryString();
        $branches = options('branches');
        return view('admin.fees.payments', compact('payments', 'total', 'branches'));
    }

    public function destroyPayment($id)
    {
        Fees::reverse(FeePayment::with('items')->findOrFail($id));
        activity('Deleted payment', '#'.$id);
        return back()->with('success', __('Payment deleted and invoices restored.'));
    }

    public function receipt($id)
    {
        $payment = FeePayment::with('student.guardian', 'student.enrollment.schoolClass', 'student.enrollment.section', 'items.invoice.items', 'collector')->findOrFail($id);
        return view('admin.fees.receipt', compact('payment'));
    }

    protected function dueQuery(Request $request)
    {
        $month = $request->input('month');
        $sub = fn () => FeeInvoice::query()->whereColumn('fee_invoices.student_id', 'students.id')->where('fee_invoices.due', '>', 0)
            ->when($month, fn ($q) => $q->where('fee_invoices.month', '<=', $month));
        return StudentQuery::make($request)->where('students.status', 'active')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('fee_invoices')->whereColumn('fee_invoices.student_id', 'students.id')
                ->where('fee_invoices.institute_id', tid())->where('fee_invoices.due', '>', 0)->when($month, fn ($w) => $w->where('fee_invoices.month', '<=', $month)))
            ->addSelect(['total_due' => $sub()->selectRaw('sum(fee_invoices.due)'), 'invoice_count' => $sub()->selectRaw('count(*)')]);
    }

    public function dueList(Request $request)
    {
        $q = StudentQuery::sorted($this->dueQuery($request))->with('guardian');
        $maps = ['classes' => options('school_classes'), 'sections' => options('sections')];
        $rows = $q->get();
        if ($request->filled('export')) {
            $head = [__('Student ID'), __('Name'), __('Class'), __('Section'), __('Roll'), __('Guardian Phone'), __('Invoices'), __('Due')];
            $data = $rows->map(fn ($s) => [$s->sid, $s->name, $maps['classes'][$s->school_class_id] ?? '', $maps['sections'][$s->section_id] ?? '', $s->roll, $s->guardian?->primaryPhone(), $s->invoice_count, (float) $s->total_due])->all();
            return $request->export === 'excel' ? Xlsx::download('due-list.xlsx', $head, $data) : view('admin.students.print', compact('head', 'data'));
        }
        $opt = StudentQuery::filterOptions();
        return view('admin.fees.due-list', compact('rows', 'opt', 'maps'));
    }

    public function reminder(Request $request)
    {
        $opt = StudentQuery::filterOptions();
        $templates = \App\Models\SmsTemplate::orderBy('name')->get();
        $rows = $request->filled('preview') ? $this->dueQuery($request)->with('guardian')->get() : collect();
        return view('admin.fees.reminder', compact('opt', 'templates', 'rows'));
    }

    public function reminderSend(Request $request)
    {
        $request->validate(['message' => 'required|string|max:1000']);
        $maps = ['classes' => options('school_classes')];
        $rows = $this->dueQuery($request)->with('guardian')->get();
        $recipients = [];
        foreach ($rows as $s) {
            $recipients[] = ['phone' => $s->guardian?->primaryPhone() ?: $s->phone, 'name' => $s->name, 'message' => Sms::fill($request->message, [
                'name' => $s->name, 'class' => $maps['classes'][$s->school_class_id] ?? '', 'roll' => $s->roll, 'due' => number_format((float) $s->total_due, 2), 'month' => month_label($request->month ?: now()->format('Y-m')),
            ])];
        }
        [$q, $skip] = Sms::queue($recipients, null, 'due_reminder');
        return back()->with('success', __(':q SMS queued, :s skipped (no phone / no balance).', ['q' => $q, 's' => $skip]));
    }
}
