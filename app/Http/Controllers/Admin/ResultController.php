<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EnrollmentSubject;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Mark;
use App\Models\Student;
use App\Models\Subject;
use App\Services\Results;
use App\Support\StudentQuery;
use App\Support\Xlsx;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    protected function exams()
    {
        return Exam::with('schoolClass', 'academicSession')->orderByDesc('id')->get();
    }

    /** Subjects configured for a class (falls back to all subjects). */
    public static function classSubjects(int $classId, ?int $groupId = null)
    {
        $ids = \App\Models\ClassSubject::where('school_class_id', $classId)
            ->when($groupId, fn ($q) => $q->where(fn ($w) => $w->whereNull('study_group_id')->orWhere('study_group_id', $groupId)))
            ->orderBy('sort_order')->pluck('subject_id')->unique();
        return $ids->isEmpty() ? Subject::orderBy('id')->get() : Subject::whereIn('id', $ids)->get()->sortBy(fn ($s) => $ids->search($s->id))->values();
    }

    public function entry(Request $request)
    {
        $exams = $this->exams();
        $exam = $request->filled('exam_id') ? Exam::find($request->exam_id) : null;
        $subjects = $exam ? static::classSubjects($exam->school_class_id, $request->integer('study_group_id') ?: null) : collect();
        $students = collect();
        $components = collect();
        $existing = collect();
        if ($exam && $request->filled('subject_id')) {
            $req = new Request(['academic_session_id' => $exam->academic_session_id, 'school_class_id' => $exam->school_class_id,
                'section_id' => $request->section_id, 'study_group_id' => $request->study_group_id, 'branch_id' => $exam->branch_id]);
            $students = StudentQuery::sorted(StudentQuery::make($req, false)->where('students.status', 'active'))->get();
            // only students who take this subject (if subjects are configured per enrollment)
            $takers = EnrollmentSubject::whereIn('enrollment_id', $students->pluck('enrollment_id'))->where('subject_id', $request->subject_id)->pluck('enrollment_id');
            $anyConfigured = EnrollmentSubject::whereIn('enrollment_id', $students->pluck('enrollment_id'))->exists();
            if ($anyConfigured) {
                $students = $students->filter(fn ($s) => $takers->contains($s->enrollment_id))->values();
            }
            $components = Results::components($exam->school_class_id, (int) $request->subject_id);
            $existing = Mark::where('exam_id', $exam->id)->where('subject_id', $request->subject_id)->get()->keyBy('student_id');
        }
        $opt = StudentQuery::filterOptions();
        return view('admin.result.entry', compact('exams', 'exam', 'subjects', 'students', 'components', 'existing', 'opt'));
    }

    public function entryStore(Request $request)
    {
        $data = $request->validate([
            'exam_id' => ['required', \Illuminate\Validation\Rule::exists('exams', 'id')->where('institute_id', tid())],
            'subject_id' => ['required', \Illuminate\Validation\Rule::exists('subjects', 'id')->where('institute_id', tid())],
            'marks' => 'array', 'absent' => 'array', 'enrollment' => 'array',
        ]);
        $exam = Exam::findOrFail($data['exam_id']);
        $components = Results::components($exam->school_class_id, (int) $data['subject_id']);
        $max = $components->keyBy('mark_component_id');
        $n = 0;
        foreach ($data['enrollment'] ?? [] as $studentId => $enrollmentId) {
            $vals = [];
            foreach ($data['marks'][$studentId] ?? [] as $cid => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $v = (float) $v;
                if (isset($max[$cid]) && ($v < 0 || $v > $max[$cid]->full_marks)) {
                    return back()->withInput()->with('error', __('Marks cannot exceed full marks (:m).', ['m' => $max[$cid]->full_marks]));
                }
                $vals[$cid] = $v;
            }
            $absent = ! empty($data['absent'][$studentId]);
            if (! $vals && ! $absent) {
                continue;
            }
            [$total, $grade, $point] = Results::evaluate($components, $vals, $absent);
            Mark::updateOrCreate(['exam_id' => $exam->id, 'student_id' => $studentId, 'subject_id' => $data['subject_id']], [
                'enrollment_id' => $enrollmentId, 'components' => $vals, 'total' => $total, 'grade' => $grade, 'point' => $point, 'is_absent' => $absent,
            ]);
            $n++;
        }
        return back()->with('success', __(':n marks saved. Run "Generate Position" after all subjects are entered.', ['n' => $n]));
    }

    public function generate()
    {
        $exams = $this->exams();
        $counts = ExamResult::selectRaw('exam_id, count(*) as c')->groupBy('exam_id')->pluck('c', 'exam_id');
        return view('admin.result.generate', compact('exams', 'counts'));
    }

    public function generateStore(Request $request)
    {
        $exam = Exam::findOrFail($request->validate(['exam_id' => 'required|integer'])['exam_id']);
        $n = Results::generate($exam);
        if ($request->boolean('publish')) {
            $exam->update(['is_published' => true]);
        }
        return back()->with('success', __('Result generated for :n students.', ['n' => $n]));
    }

    public function report(Request $request)
    {
        $exams = $this->exams();
        $exam = $request->filled('exam_id') ? Exam::with('schoolClass', 'examTerm', 'academicSession')->find($request->exam_id) : null;
        $tab = $request->input('tab', 'tabulation');
        $opt = StudentQuery::filterOptions();
        $data = [];
        if ($exam) {
            $subjects = static::classSubjects($exam->school_class_id);
            $results = ExamResult::with('student', 'enrollment.section')->where('exam_id', $exam->id)
                ->when($request->filled('section_id'), fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('section_id', $request->section_id)))
                ->orderBy('class_position')->get();
            $marks = Mark::where('exam_id', $exam->id)->get()->groupBy('student_id');
            $data = compact('subjects', 'results', 'marks');
            if ($tab === 'subject' && $request->filled('subject_id')) {
                $data['subjectMarks'] = Mark::with('student')->where('exam_id', $exam->id)->where('subject_id', $request->subject_id)->orderByDesc('total')->get();
            }
            if ($request->filled('export') && $tab === 'tabulation') {
                $head = array_merge([__('Position'), __('Roll'), __('Name')], $subjects->pluck('name')->all(), [__('Total'), __('GPA'), __('Grade')]);
                $rows = $results->map(fn ($r) => array_merge([$r->class_position, $r->enrollment?->roll, $r->student?->name],
                    $subjects->map(fn ($s) => ($m = ($marks[$r->student_id] ?? collect())->firstWhere('subject_id', $s->id)) ? $m->total.' ('.$m->grade.')' : '')->all(),
                    [(float) $r->total_marks, number_format($r->gpa, 2), $r->grade]))->all();
                if ($request->export === 'excel') {
                    return Xlsx::download('tabulation.xlsx', $head, $rows);
                }
            }
        }
        return view('admin.result.report', compact('exams', 'exam', 'tab', 'opt') + $data);
    }

    public function marksheet(Request $request, $examId, $studentId)
    {
        $exam = Exam::with('schoolClass', 'examTerm', 'academicSession')->findOrFail($examId);
        $ids = $studentId === 'all' ? ExamResult::where('exam_id', $exam->id)
            ->when($request->filled('section_id'), fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('section_id', $request->section_id)))
            ->orderBy('class_position')->pluck('student_id') : collect([(int) $studentId]);
        $sheets = [];
        foreach ($ids as $sid) {
            $sheets[] = static::marksheetData($exam, $sid);
        }
        return view('admin.result.marksheet', compact('exam', 'sheets'));
    }

    public static function marksheetData(Exam $exam, int $sid): array
    {
        $student = Student::with('guardian', 'enrollment.section', 'enrollment.schoolClass', 'enrollment.studyGroup')->findOrFail($sid);
        $marks = Mark::with('subject')->where('exam_id', $exam->id)->where('student_id', $sid)->get();
        $types = $student->enrollment ? EnrollmentSubject::where('enrollment_id', $student->enrollment->id)->pluck('subject_type', 'subject_id') : collect();
        $result = ExamResult::where('exam_id', $exam->id)->where('student_id', $sid)->first();
        $highest = Mark::where('exam_id', $exam->id)->selectRaw('subject_id, max(total) as m')->groupBy('subject_id')->pluck('m', 'subject_id');
        $components = [];
        foreach ($marks as $m) {
            $components[$m->subject_id] = Results::components($exam->school_class_id, $m->subject_id);
        }
        return compact('student', 'marks', 'types', 'result', 'highest', 'components');
    }
}
