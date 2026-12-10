<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Event;
use App\Models\Exam;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (in_array($user->role, ['student', 'parent'], true)) {
            return app(\App\Http\Controllers\Panel\PortalController::class)->dashboard($request);
        }
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $notices = Notice::where('is_published', true)->orderByDesc('date')->limit(5)->get();
        $events = Event::where('is_published', true)->whereDate('start_date', '>=', $today)->orderBy('start_date')->limit(5)->get();

        if ($user->role === 'teacher') {
            $emp = $user->employee;
            $day = strtolower(now()->format('l'));
            $routine = $emp ? \App\Models\ClassRoutine::with('schoolClass', 'section', 'subject')->where('employee_id', $emp->id)->where('day', $day)->orderBy('start_time')->get() : collect();
            $live = $emp ? \App\Models\LiveClass::where('employee_id', $emp->id)->where('start_at', '>=', now()->subHour())->orderBy('start_at')->limit(5)->get() : collect();
            $homeworks = $emp ? \App\Models\Homework::where('employee_id', $emp->id)->count() : 0;
            return view('admin.dashboard-staff', compact('routine', 'live', 'homeworks', 'notices', 'events', 'emp'));
        }

        if (in_array($user->role, ['librarian', 'receptionist'], true)) {
            $stats = $user->role === 'librarian' ? [
                [__('Total Books'), (int) \App\Models\Book::sum('quantity'), 'book'],
                [__('Available'), (int) \App\Models\Book::sum('available'), 'check'],
                [__('Issued'), \App\Models\BookIssue::where('status', 'issued')->count(), 'clipboard'],
                [__('Overdue'), \App\Models\BookIssue::where('status', 'issued')->whereDate('due_date', '<', $today)->count(), 'bell'],
            ] : [
                [__('Enquiries Today'), \App\Models\AdmissionEnquiry::whereDate('date', $today)->count(), 'user-plus'],
                [__('Visitors Today'), \App\Models\Visitor::whereDate('date', $today)->count(), 'users'],
                [__('Calls Today'), \App\Models\PhoneCall::whereDate('date', $today)->count(), 'phone'],
                [__('Pending Complains'), \App\Models\Complain::where('status', 'pending')->count(), 'bell'],
            ];
            return view('admin.dashboard-simple', compact('stats', 'notices', 'events'));
        }

        $activeStudents = Student::where('status', 'active')->count();
        $employees = Employee::where('status', 'active')->count();
        $teachers = Employee::where('status', 'active')->where('is_teacher', true)->count();
        $branches = Branch::where('is_active', true)->get();
        $todayAtt = StudentAttendance::where('date', $today)->selectRaw("sum(case when status in ('P','L') then 1 else 0 end) as present, count(*) as total")->first();
        $attPct = $activeStudents ? round(((int) $todayAtt->present) / $activeStudents * 100, 1) : 0;
        $monthCollection = (float) FeePayment::whereDate('paid_at', '>=', $monthStart)->sum('amount');
        $dues = (float) FeeInvoice::sum('due');
        $upcomingExams = Exam::with('examTerm', 'schoolClass')->whereDate('start_date', '>=', $today)->orderBy('start_date')->limit(5)->get();

        // Charts: last 6 months collection vs expense
        $chart = ['labels' => [], 'income' => [], 'expense' => []];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $chart['labels'][] = $m->translatedFormat('M Y');
            $chart['income'][] = (float) FeePayment::whereBetween('paid_at', [$m->toDateString(), $m->copy()->endOfMonth()->toDateString()])->sum('amount');
            $chart['expense'][] = (float) Transaction::where('type', 'expense')->whereBetween('date', [$m->toDateString(), $m->copy()->endOfMonth()->toDateString()])->sum('amount');
        }
        $att = ['labels' => [], 'pct' => []];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $att['labels'][] = $d->translatedFormat('D d');
            $p = StudentAttendance::where('date', $d->toDateString())->whereIn('status', ['P', 'L'])->count();
            $att['pct'][] = $activeStudents ? round($p / $activeStudents * 100, 1) : 0;
        }

        $recentPayments = FeePayment::with('student', 'branch')->orderByDesc('id')->limit(8)->get();

        $branchStats = $branches->map(function ($b) use ($today, $monthStart) {
            $sids = \App\Models\Enrollment::where('branch_id', $b->id)->where('is_primary', true)->pluck('student_id');
            $active = Student::whereIn('id', $sids)->where('status', 'active')->count();
            $present = StudentAttendance::where('date', $today)->where('branch_id', $b->id)->whereIn('status', ['P', 'L'])->count();
            return [
                'name' => $b->name,
                'students' => $active,
                'employees' => Employee::where('branch_id', $b->id)->where('status', 'active')->count(),
                'attendance' => $active ? round($present / $active * 100, 1) : 0,
                'collection' => (float) FeePayment::where('branch_id', $b->id)->whereDate('paid_at', '>=', $monthStart)->sum('amount'),
                'due' => (float) FeeInvoice::where('branch_id', $b->id)->sum('due'),
            ];
        });

        // Operational health checklist
        $billedThisMonth = (float) FeeInvoice::where('month', now()->format('Y-m'))->sum('total');
        $paidThisMonth = (float) FeeInvoice::where('month', now()->format('Y-m'))->sum('paid');
        $empMarked = EmployeeAttendance::where('date', $today)->count();
        $health = [
            ['label' => __('Student attendance taken today'), 'ok' => (int) $todayAtt->total > 0],
            ['label' => __('Employee attendance taken today'), 'ok' => $empMarked > 0],
            ['label' => __('Monthly invoices generated'), 'ok' => $billedThisMonth > 0],
            ['label' => __('Fee collection rate ≥ 50% this month'), 'ok' => $billedThisMonth > 0 && $paidThisMonth / $billedThisMonth >= 0.5],
            ['label' => __('SMS balance above 100'), 'ok' => tenant()->sms_balance > 100],
            ['label' => __('Current academic session set'), 'ok' => (bool) current_session()],
        ];
        $healthScore = (int) round(collect($health)->where('ok', true)->count() / count($health) * 100);
        $collectionRate = $billedThisMonth > 0 ? round($paidThisMonth / $billedThisMonth * 100) : 0;

        return view('admin.dashboard', compact('activeStudents', 'employees', 'teachers', 'branches', 'attPct', 'monthCollection', 'dues',
            'upcomingExams', 'chart', 'att', 'recentPayments', 'branchStats', 'health', 'healthScore', 'events', 'notices', 'todayAtt', 'collectionRate'));
    }
}
