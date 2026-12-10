<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Admin\ResultController;
use App\Http\Controllers\Controller;
use App\Models\ClassRoutine;
use App\Models\Event;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Homework;
use App\Models\HomeworkEvaluation;
use App\Models\LiveClass;
use App\Models\Notice;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudyMaterial;
use Illuminate\Http\Request;

/** Student & Parent panel. A parent can switch between children. */
class PortalController extends Controller
{
    protected function children()
    {
        $u = auth()->user();
        if ($u->role === 'student') {
            return Student::with('enrollment.schoolClass', 'enrollment.section')->where('user_id', $u->id)->get();
        }
        $g = $u->guardian;
        return $g ? Student::with('enrollment.schoolClass', 'enrollment.section')->where('guardian_id', $g->id)->where('status', 'active')->get() : collect();
    }

    protected function child(): Student
    {
        $kids = $this->children();
        abort_if($kids->isEmpty(), 403, __('No student is linked to your account.'));
        $id = session('child_id');
        return $kids->firstWhere('id', $id) ?? $kids->first();
    }

    protected function view(string $name, array $data = [])
    {
        return view('portal.'.$name, $data + ['child' => $this->child(), 'children' => $this->children()]);
    }

    public function switchChild($id)
    {
        abort_unless($this->children()->contains('id', (int) $id), 403);
        session(['child_id' => (int) $id]);
        return back();
    }

    public function dashboard(Request $request)
    {
        $c = $this->child();
        $e = $c->enrollment;
        $month = now()->format('Y-m');
        $att = StudentAttendance::where('student_id', $c->id)->where('date', 'like', $month.'%')->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $due = FeeInvoice::where('student_id', $c->id)->sum('due');
        $homeworks = $e ? Homework::with('subject')->where('school_class_id', $e->school_class_id)->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $e->section_id))->orderByDesc('assign_date')->limit(5)->get() : collect();
        $notices = Notice::where('is_published', true)->whereIn('audience', ['all', auth()->user()->role === 'parent' ? 'parents' : 'students'])->orderByDesc('date')->limit(5)->get();
        $events = Event::where('is_published', true)->whereDate('start_date', '>=', now()->toDateString())->orderBy('start_date')->limit(5)->get();
        $result = ExamResult::with('exam')->where('student_id', $c->id)->whereHas('exam', fn ($q) => $q->where('is_published', true))->latest('id')->first();
        return $this->view('dashboard', compact('att', 'due', 'homeworks', 'notices', 'events', 'result'));
    }

    public function profile()
    {
        $c = $this->child()->load('guardian', 'enrollment.schoolClass', 'enrollment.section', 'enrollment.studyGroup', 'enrollment.academicSession');
        return $this->view('profile');
    }

    public function attendance(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $rows = StudentAttendance::where('student_id', $this->child()->id)->where('date', 'like', $month.'%')->orderBy('date')->get()->keyBy(fn ($a) => (int) substr((string) $a->date, 8, 2));
        return $this->view('attendance', compact('month', 'rows'));
    }

    public function fees()
    {
        $c = $this->child();
        $invoices = FeeInvoice::with('items')->where('student_id', $c->id)->orderByDesc('id')->get();
        $payments = FeePayment::where('student_id', $c->id)->orderByDesc('id')->get();
        return $this->view('fees', compact('invoices', 'payments'));
    }

    public function receipt($id)
    {
        $payment = FeePayment::with('student.guardian', 'student.enrollment.schoolClass', 'student.enrollment.section', 'items.invoice.items', 'collector')
            ->where('student_id', $this->child()->id)->findOrFail($id);
        return view('admin.fees.receipt', compact('payment'));
    }

    public function homework()
    {
        $c = $this->child();
        $e = $c->enrollment;
        $rows = $e ? Homework::with('subject', 'employee')->where('school_class_id', $e->school_class_id)->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $e->section_id))->orderByDesc('assign_date')->paginate(20) : collect();
        $evals = HomeworkEvaluation::where('student_id', $c->id)->get()->keyBy('homework_id');
        return $this->view('homework', compact('rows', 'evals'));
    }

    public function routine()
    {
        $e = $this->child()->enrollment;
        $rows = $e ? ClassRoutine::with('subject', 'employee')->where('school_class_id', $e->school_class_id)->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $e->section_id))->orderBy('start_time')->get() : collect();
        return $this->view('routine', ['rows' => $rows->groupBy('day')]);
    }

    public function exams()
    {
        $e = $this->child()->enrollment;
        $exams = $e ? Exam::with('examTerm')->where('school_class_id', $e->school_class_id)->where('academic_session_id', $e->academic_session_id)->orderByDesc('id')->get() : collect();
        $schedules = ExamSchedule::with('subject', 'examHall')->whereIn('exam_id', $exams->pluck('id'))->orderBy('date')->get()->groupBy('exam_id');
        return $this->view('exams', compact('exams', 'schedules'));
    }

    public function results()
    {
        $results = ExamResult::with('exam')->where('student_id', $this->child()->id)->whereHas('exam', fn ($q) => $q->where('is_published', true))->orderByDesc('id')->get();
        return $this->view('results', compact('results'));
    }

    public function marksheet($examId)
    {
        $exam = Exam::with('schoolClass', 'examTerm', 'academicSession')->where('is_published', true)->findOrFail($examId);
        $sheets = [ResultController::marksheetData($exam, $this->child()->id)];
        return view('admin.result.marksheet', compact('exam', 'sheets'));
    }

    public function admitCard($examId)
    {
        $c = $this->child();
        $exam = Exam::with('schoolClass', 'examTerm', 'academicSession')->findOrFail($examId);
        abort_unless($c->enrollment && $c->enrollment->school_class_id === $exam->school_class_id, 403);
        $template = \App\Models\CardTemplate::where('type', 'admit')->first() ?? new \App\Models\CardTemplate(['design' => 'classic', 'primary_color' => '#1e3a8a', 'accent_color' => '#b45309', 'show_qr' => true]);
        $students = \App\Support\StudentQuery::make(new Request(['academic_session_id' => $exam->academic_session_id]), false)->where('students.id', $c->id)->where('e.school_class_id', $exam->school_class_id)->with('guardian')->get();
        $schedule = ExamSchedule::with('subject', 'examHall')->where('exam_id', $exam->id)->orderBy('date')->get();
        $sections = options('sections');
        return view('admin.cards.admit-print', compact('exam', 'students', 'schedule', 'template', 'sections'));
    }

    public function materials()
    {
        $e = $this->child()->enrollment;
        $rows = StudyMaterial::with('subject')->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $e?->school_class_id))->orderByDesc('id')->paginate(20);
        return $this->view('materials', compact('rows'));
    }

    public function events()
    {
        $events = Event::with('eventType')->where('is_published', true)->orderByDesc('start_date')->limit(30)->get();
        $notices = Notice::where('is_published', true)->whereIn('audience', ['all', auth()->user()->role === 'parent' ? 'parents' : 'students'])->orderByDesc('date')->limit(30)->get();
        return $this->view('events', compact('events', 'notices'));
    }

    public function live()
    {
        $e = $this->child()->enrollment;
        $rows = $e ? LiveClass::with('subject', 'employee')->where('school_class_id', $e->school_class_id)->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $e->section_id))->orderByDesc('start_at')->limit(30)->get() : collect();
        return $this->view('live', compact('rows'));
    }
}
