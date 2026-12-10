<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdvanceSalary;
use App\Models\LeaveApplication;
use App\Models\SalaryPayment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Self-service pages for any employee (teacher, accountant ...): leave & advance applications, salary slips. */
class MyController extends Controller
{
    protected function employee()
    {
        $e = auth()->user()->employee;
        abort_if(! $e, 403, __('Your login is not linked to an employee profile.'));
        return $e;
    }

    public function applications()
    {
        $e = auth()->user()->employee;
        $leaves = $e ? LeaveApplication::with('leaveCategory')->where('employee_id', $e->id)->orderByDesc('id')->get() : collect();
        $advances = $e ? AdvanceSalary::where('employee_id', $e->id)->orderByDesc('id')->get() : collect();
        $categories = \App\Models\LeaveCategory::orderBy('name')->get();
        $used = $e ? LeaveApplication::where('employee_id', $e->id)->where('status', 'approved')->whereYear('from_date', now()->year)->selectRaw('leave_category_id, sum(days) as d')->groupBy('leave_category_id')->pluck('d', 'leave_category_id') : collect();
        return view('admin.my.applications', compact('e', 'leaves', 'advances', 'categories', 'used'));
    }

    public function leave(Request $request)
    {
        $e = $this->employee();
        $data = $request->validate([
            'leave_category_id' => ['required', Rule::exists('leave_categories', 'id')->where('institute_id', tid())],
            'from_date' => 'required|date', 'to_date' => 'required|date|after_or_equal:from_date', 'reason' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $data['days'] = \Carbon\Carbon::parse($data['from_date'])->diffInDays(\Carbon\Carbon::parse($data['to_date'])) + 1;
        $data['attachment'] = $request->hasFile('attachment') ? store_upload($request->file('attachment'), 'leaves') : null;
        LeaveApplication::create($data + ['employee_id' => $e->id, 'status' => 'pending']);
        return back()->with('success', __('Leave application submitted.'));
    }

    public function advance(Request $request)
    {
        $e = $this->employee();
        $data = $request->validate(['amount' => 'required|numeric|min:1', 'reason' => 'required|string|max:1000', 'deduct_month' => 'nullable|date_format:Y-m']);
        AdvanceSalary::create($data + ['employee_id' => $e->id, 'status' => 'pending']);
        return back()->with('success', __('Advance salary request submitted.'));
    }

    public function salary()
    {
        $e = $this->employee();
        $rows = SalaryPayment::where('employee_id', $e->id)->orderByDesc('month')->get();
        return view('admin.my.salary', compact('e', 'rows'));
    }
}
