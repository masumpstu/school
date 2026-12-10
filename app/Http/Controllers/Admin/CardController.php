<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CardTemplate;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Support\StudentQuery;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function id(Request $request)
    {
        $type = $request->input('type', 'student');
        $templates = CardTemplate::whereIn('type', ['student', 'employee'])->orderByDesc('is_default')->get();
        $template = $request->filled('template') ? CardTemplate::find($request->template) : $templates->firstWhere('type', $type);
        if ($template && $request->boolean('preview')) {
            $type = $template->type;
        }
        $opt = StudentQuery::filterOptions();
        $people = collect();
        if ($request->boolean('preview') && $template) {
            $people = $type === 'employee' ? Employee::with('designation')->limit(2)->get() : StudentQuery::make($request)->where('students.status', 'active')->with('guardian')->limit(2)->get();
        } elseif ($request->filled('ids') || $request->filled('go')) {
            if ($type === 'employee') {
                $people = Employee::with('designation', 'department')->where('status', 'active')
                    ->when($request->filled('ids'), fn ($q) => $q->whereIn('id', (array) $request->ids))
                    ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))->orderBy('name')->get();
            } else {
                $q = StudentQuery::make($request)->where('students.status', 'active')->with('guardian');
                if ($request->filled('ids')) {
                    $q->whereIn('students.id', (array) $request->ids);
                }
                $people = StudentQuery::sorted($q)->get();
            }
        }
        if ($people->count() && $template) {
            $maps = ['classes' => options('school_classes'), 'sections' => options('sections'), 'groups' => options('study_groups')];
            return view('admin.cards.id-print', compact('people', 'template', 'type', 'maps'));
        }
        $branches = $opt['branches'];
        return view('admin.cards.id', compact('templates', 'template', 'type', 'opt', 'branches'));
    }

    public function admit(Request $request)
    {
        $exams = Exam::with('schoolClass', 'academicSession')->orderByDesc('id')->get();
        $templates = CardTemplate::where('type', 'admit')->get();
        $opt = StudentQuery::filterOptions();
        if ($request->filled('exam_id') && $request->filled('go')) {
            $exam = Exam::with('schoolClass', 'examTerm', 'academicSession')->findOrFail($request->exam_id);
            $template = $templates->firstWhere('id', (int) $request->template) ?? $templates->first() ?? new CardTemplate(['design' => 'classic', 'primary_color' => '#1e3a8a', 'accent_color' => '#b45309', 'show_qr' => true, 'signature_title' => 'Principal']);
            $req = new Request(['academic_session_id' => $exam->academic_session_id, 'school_class_id' => $exam->school_class_id, 'section_id' => $request->section_id]);
            $students = StudentQuery::sorted(StudentQuery::make($req, false)->where('students.status', 'active')->with('guardian'))->get();
            if ($request->boolean('only_paid')) {
                $students = $students->filter(fn ($s) => $s->totalDue() <= 0)->values();
            }
            $schedule = ExamSchedule::with('subject', 'examHall')->where('exam_id', $exam->id)->orderBy('date')->orderBy('start_time')->get();
            $sections = options('sections');
            return view('admin.cards.admit-print', compact('exam', 'students', 'schedule', 'template', 'sections'));
        }
        return view('admin.cards.admit', compact('exams', 'templates', 'opt'));
    }
}
