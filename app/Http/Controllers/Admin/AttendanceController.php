<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceLog;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\StudentAttendance;
use App\Services\Attendance;
use App\Support\StudentQuery;
use App\Support\Xlsx;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function students(Request $request)
    {
        $opt = StudentQuery::filterOptions();
        $date = $request->input('date', now()->toDateString());
        $students = collect();
        $existing = collect();
        if ($request->filled('school_class_id')) {
            $students = StudentQuery::sorted(StudentQuery::make($request)->where('students.status', 'active'))->get();
            $existing = StudentAttendance::where('date', $date)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        }
        return view('admin.attendance.students', compact('opt', 'date', 'students', 'existing'));
    }

    public function studentsStore(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date|before_or_equal:today',
            'status' => 'required|array',
            'status.*' => 'in:P,L,A,LV',
            'note' => 'nullable|array',
        ]);
        $students = \App\Models\Student::with('enrollment')->whereIn('id', array_keys($data['status']))->get()->keyBy('id');
        $absent = [];
        foreach ($data['status'] as $sid => $status) {
            $s = $students[$sid] ?? null;
            if (! $s) {
                continue;
            }
            $e = $s->enrollment;
            $att = StudentAttendance::firstOrNew(['student_id' => $sid, 'date' => $data['date']]);
            $att->fill(['enrollment_id' => $e?->id, 'branch_id' => $e?->branch_id, 'school_class_id' => $e?->school_class_id, 'section_id' => $e?->section_id,
                'status' => $status, 'note' => $data['note'][$sid] ?? null, 'source' => $att->source === 'device' ? 'device' : 'manual'])->save();
            if ($status === 'A') {
                $absent[] = $sid;
            }
        }
        $sms = $request->boolean('send_sms') ? Attendance::notifyAbsent($data['date'], $absent) : 0;
        if ($request->boolean('send_sms') && ! tsetting('attendance.absent_sms')) {
            tenant()->putSettings(['attendance.absent_sms' => true]);
            $sms = Attendance::notifyAbsent($data['date'], $absent);
        }
        return back()->with('success', __('Attendance saved.').($sms ? ' '.__(':n absent SMS queued.', ['n' => $sms]) : ''));
    }

    public function studentReport(Request $request)
    {
        $opt = StudentQuery::filterOptions();
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $days = $start->daysInMonth;
        $students = collect();
        $grid = [];
        if ($request->filled('school_class_id')) {
            $students = StudentQuery::sorted(StudentQuery::make($request)->where('students.status', 'active'))->get();
            foreach (StudentAttendance::whereIn('student_id', $students->pluck('id'))->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->get() as $a) {
                $grid[$a->student_id][(int) substr((string) $a->date, 8, 2)] = $a->status;
            }
        }
        if ($request->filled('export') && $students->count()) {
            $head = array_merge([__('Roll'), __('Name')], range(1, $days), ['P', 'L', 'A', 'LV', '%']);
            $data = $students->map(function ($s) use ($grid, $days) {
                $row = [$s->roll, $s->name];
                $c = ['P' => 0, 'L' => 0, 'A' => 0, 'LV' => 0];
                for ($d = 1; $d <= $days; $d++) {
                    $v = $grid[$s->id][$d] ?? '';
                    $row[] = $v;
                    if ($v) {
                        $c[$v]++;
                    }
                }
                $tot = array_sum($c);
                return array_merge($row, array_values($c), [$tot ? round(($c['P'] + $c['L']) / $tot * 100) : 0]);
            })->all();
            if ($request->export === 'excel') {
                return Xlsx::download('attendance-'.$month.'.xlsx', $head, $data);
            }
            return view('admin.attendance.report-print', ['title' => __('Student Attendance Report').' - '.month_label($month), 'head' => $head, 'data' => $data]);
        }
        return view('admin.attendance.student-report', compact('opt', 'month', 'days', 'students', 'grid', 'start'));
    }

    public function employees(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $employees = Employee::with('designation')->where('status', 'active')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->orderBy('name')->get();
        $existing = EmployeeAttendance::where('date', $date)->get()->keyBy('employee_id');
        $branches = options('branches');
        $departments = options('departments');
        return view('admin.attendance.employees', compact('date', 'employees', 'existing', 'branches', 'departments'));
    }

    public function employeesStore(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date|before_or_equal:today',
            'status' => 'required|array', 'status.*' => 'in:P,L,A,LV',
            'in_time' => 'nullable|array', 'out_time' => 'nullable|array',
        ]);
        $emps = Employee::whereIn('id', array_keys($data['status']))->get()->keyBy('id');
        foreach ($data['status'] as $id => $status) {
            if (! isset($emps[$id])) {
                continue;
            }
            $att = EmployeeAttendance::firstOrNew(['employee_id' => $id, 'date' => $data['date']]);
            $att->fill(['branch_id' => $emps[$id]->branch_id, 'status' => $status, 'in_time' => $data['in_time'][$id] ?? $att->in_time, 'out_time' => $data['out_time'][$id] ?? $att->out_time])->save();
        }
        return back()->with('success', __('Attendance saved.'));
    }

    public function employeeReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $days = $start->daysInMonth;
        $employees = Employee::where('status', 'active')->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))->orderBy('name')->get();
        $grid = [];
        foreach (EmployeeAttendance::whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->get() as $a) {
            $grid[$a->employee_id][(int) substr((string) $a->date, 8, 2)] = $a->status;
        }
        if ($request->filled('export')) {
            $head = array_merge([__('ID'), __('Name')], range(1, $days), ['P', 'L', 'A', 'LV']);
            $data = $employees->map(function ($e) use ($grid, $days) {
                $row = [$e->emp_id, $e->name];
                $c = ['P' => 0, 'L' => 0, 'A' => 0, 'LV' => 0];
                for ($d = 1; $d <= $days; $d++) {
                    $v = $grid[$e->id][$d] ?? '';
                    $row[] = $v;
                    if ($v) {
                        $c[$v]++;
                    }
                }
                return array_merge($row, array_values($c));
            })->all();
            if ($request->export === 'excel') {
                return Xlsx::download('employee-attendance-'.$month.'.xlsx', $head, $data);
            }
            return view('admin.attendance.report-print', ['title' => __('Employee Attendance Report').' - '.month_label($month), 'head' => $head, 'data' => $data]);
        }
        $branches = options('branches');
        return view('admin.attendance.employee-report', compact('month', 'days', 'employees', 'grid', 'start', 'branches'));
    }

    public function deviceLogs(Request $request)
    {
        $logs = DeviceLog::with('device')->when($request->filled('date'), fn ($q) => $q->whereDate('punched_at', $request->date))
            ->when($request->filled('pin'), fn ($q) => $q->where('pin', $request->pin))->orderByDesc('punched_at')->paginate(50)->withQueryString();
        $devices = \App\Models\Device::all();
        return view('admin.attendance.device-logs', compact('logs', 'devices'));
    }
}
