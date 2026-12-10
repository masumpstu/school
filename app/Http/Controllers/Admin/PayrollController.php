<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdvanceSalary;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Models\SalaryTemplate;
use App\Services\Accounting;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function templates(Request $request)
    {
        $templates = SalaryTemplate::orderBy('name')->get();
        $edit = $request->filled('edit') ? SalaryTemplate::find($request->edit) : null;
        return view('admin.payroll.templates', compact('templates', 'edit'));
    }

    public function templateStore(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:255',
            'basic' => 'required|numeric|min:0',
            'allowances' => 'nullable|array', 'allowances.*.name' => 'nullable|string|max:100', 'allowances.*.amount' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|array', 'deductions.*.name' => 'nullable|string|max:100', 'deductions.*.amount' => 'nullable|numeric|min:0',
        ]);
        $clean = fn ($rows) => array_values(array_filter($rows ?? [], fn ($r) => ! empty($r['name']) && (float) ($r['amount'] ?? 0) > 0));
        $t = ! empty($data['id']) ? SalaryTemplate::findOrFail($data['id']) : new SalaryTemplate();
        $t->fill(['name' => $data['name'], 'basic' => $data['basic'], 'allowances' => $clean($data['allowances'] ?? []), 'deductions' => $clean($data['deductions'] ?? [])]);
        $t->computeTotals();
        $t->save();
        return redirect(t_url('payroll/templates'))->with('success', __('Salary template saved.'));
    }

    public function templateDestroy($id)
    {
        if (Employee::where('salary_template_id', $id)->exists()) {
            return back()->with('error', __('This template is assigned to employees.'));
        }
        SalaryTemplate::findOrFail($id)->delete();
        return back()->with('success', __('Deleted successfully.'));
    }

    public function assign(Request $request)
    {
        $employees = Employee::with('designation', 'salaryTemplate')->where('status', 'active')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))->orderBy('name')->get();
        $templates = SalaryTemplate::orderBy('name')->get();
        $branches = options('branches');
        return view('admin.payroll.assign', compact('employees', 'templates', 'branches'));
    }

    public function assignStore(Request $request)
    {
        $data = $request->validate(['template' => 'array', 'template.*' => ['nullable', Rule::exists('salary_templates', 'id')->where('institute_id', tid())]]);
        foreach ($data['template'] ?? [] as $empId => $tid) {
            Employee::whereKey($empId)->update(['salary_template_id' => $tid ?: null]);
        }
        return back()->with('success', __('Salary assigned.'));
    }

    public function payments(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $employees = Employee::with('designation', 'salaryTemplate')->where('status', 'active')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))->orderBy('name')->get();
        $paid = SalaryPayment::where('month', $month)->get()->keyBy('employee_id');
        $advances = AdvanceSalary::where('status', 'approved')->where('is_deducted', false)->where(fn ($q) => $q->whereNull('deduct_month')->orWhere('deduct_month', '<=', $month))
            ->selectRaw('employee_id, sum(amount) as total')->groupBy('employee_id')->pluck('total', 'employee_id');
        if ($request->filled('export')) {
            $head = [__('ID'), __('Name'), __('Designation'), __('Basic'), __('Allowance'), __('Deduction'), __('Advance'), __('Net'), __('Status'), __('Slip')];
            $data = $employees->map(function ($e) use ($paid, $advances) {
                $p = $paid[$e->id] ?? null;
                $t = $e->salaryTemplate;
                return [$e->emp_id, $e->name, $e->designation?->name, (float) ($p->basic ?? $t?->basic), (float) ($p->allowance ?? $t?->allowanceTotal()), (float) ($p->deduction ?? $t?->deductionTotal()),
                    (float) ($p->advance_deduction ?? ($advances[$e->id] ?? 0)), (float) ($p->net ?? 0), $p ? __('Paid') : __('Unpaid'), $p?->slip_no];
            })->all();
            return $request->export === 'excel' ? Xlsx::download('salary-'.$month.'.xlsx', $head, $data) : view('admin.students.print', compact('head', 'data'));
        }
        $accounts = options('accounts');
        $branches = options('branches');
        $history = SalaryPayment::with('employee')->orderByDesc('id')->limit(10)->get();
        return view('admin.payroll.payments', compact('month', 'employees', 'paid', 'advances', 'accounts', 'branches', 'history'));
    }

    public function pay(Request $request)
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
            'employee_ids' => 'required|array|min:1',
            'employee_ids.*' => [Rule::exists('employees', 'id')->where('institute_id', tid())],
            'bonus' => 'nullable|array', 'bonus.*' => 'nullable|numeric|min:0',
            'method' => 'required|in:cash,bkash,nagad,rocket,bank,card',
            'account_id' => ['nullable', Rule::exists('accounts', 'id')->where('institute_id', tid())],
            'paid_at' => 'required|date',
        ]);
        $n = 0;
        foreach (Employee::with('salaryTemplate')->whereIn('id', $data['employee_ids'])->get() as $e) {
            if (SalaryPayment::where('employee_id', $e->id)->where('month', $data['month'])->exists() || ! $e->salaryTemplate) {
                continue;
            }
            DB::transaction(function () use ($e, $data, &$n) {
                $t = $e->salaryTemplate;
                $adv = AdvanceSalary::where('employee_id', $e->id)->where('status', 'approved')->where('is_deducted', false)
                    ->where(fn ($q) => $q->whereNull('deduct_month')->orWhere('deduct_month', '<=', $data['month']))->get();
                $advance = (float) $adv->sum('amount');
                $bonus = (float) ($data['bonus'][$e->id] ?? 0);
                $net = max(0, (float) $t->basic + $t->allowanceTotal() - $t->deductionTotal() - $advance + $bonus);
                $p = SalaryPayment::create([
                    'slip_no' => next_number('salary_payments', 'slip_no', 'SAL-'), 'employee_id' => $e->id, 'month' => $data['month'],
                    'basic' => $t->basic, 'allowance' => $t->allowanceTotal(), 'deduction' => $t->deductionTotal(), 'advance_deduction' => $advance,
                    'bonus' => $bonus, 'net' => $net, 'method' => $data['method'], 'account_id' => $data['account_id'] ?? Accounting::defaultAccount($data['method'])->id,
                    'paid_at' => $data['paid_at'], 'paid_by' => auth()->id(),
                ]);
                AdvanceSalary::whereIn('id', $adv->pluck('id'))->update(['is_deducted' => true]);
                if ($net > 0) {
                    Accounting::post('expense', $net, 'Salary', 'salary_payment', $p->id, $p->account_id, $p->paid_at, $e->name.' - '.month_label($data['month']), $e->branch_id, $p->slip_no);
                }
                $n++;
            });
        }
        return back()->with('success', __(':n salaries paid.', ['n' => $n]));
    }

    public function paymentDestroy($id)
    {
        $p = SalaryPayment::findOrFail($id);
        DB::transaction(function () use ($p) {
            if ($p->advance_deduction > 0) {
                AdvanceSalary::where('employee_id', $p->employee_id)->where('is_deducted', true)->update(['is_deducted' => false]);
            }
            Accounting::removeSource('salary_payment', $p->id);
            $p->delete();
        });
        return back()->with('success', __('Deleted successfully.'));
    }

    public function slip($id)
    {
        $p = SalaryPayment::with('employee.designation', 'employee.department', 'employee.salaryTemplate')->findOrFail($id);
        $u = auth()->user();
        abort_unless(\App\Support\Perm::allows($u, 'salary_payments') || $p->employee?->user_id === $u->id, 403);
        return view('admin.payroll.slip', compact('p'));
    }
}
