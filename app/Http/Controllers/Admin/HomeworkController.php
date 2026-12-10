<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkEvaluation;
use App\Support\StudentQuery;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    protected function find($id): Homework
    {
        $hw = Homework::with('schoolClass', 'section', 'subject')->findOrFail($id);
        $u = auth()->user();
        abort_if($u->role === 'teacher' && $hw->employee_id !== $u->employee?->id, 403);
        return $hw;
    }

    public function evaluate($id)
    {
        $hw = $this->find($id);
        $req = new Request(['school_class_id' => $hw->school_class_id, 'section_id' => $hw->section_id]);
        $students = StudentQuery::sorted(StudentQuery::make($req)->where('students.status', 'active'))->get();
        $evals = HomeworkEvaluation::where('homework_id', $hw->id)->get()->keyBy('student_id');
        return view('admin.homework.evaluate', compact('hw', 'students', 'evals'));
    }

    public function evaluateStore(Request $request, $id)
    {
        $hw = $this->find($id);
        $data = $request->validate(['status' => 'array', 'status.*' => 'in:complete,incomplete,partial', 'marks' => 'array', 'marks.*' => 'nullable|numeric|min:0', 'remark' => 'array']);
        foreach ($data['status'] ?? [] as $sid => $st) {
            HomeworkEvaluation::updateOrCreate(['homework_id' => $hw->id, 'student_id' => $sid], [
                'status' => $st, 'marks' => $data['marks'][$sid] ?? null, 'remark' => $data['remark'][$sid] ?? null, 'evaluated_at' => now()->toDateString(),
            ]);
        }
        return back()->with('success', __('Evaluation saved.'));
    }

    public function report(Request $request)
    {
        $u = $request->user();
        $q = Homework::with('schoolClass', 'section', 'subject', 'employee')
            ->when($u->role === 'teacher', fn ($w) => $w->where('employee_id', $u->employee?->id))
            ->when($request->filled('school_class_id'), fn ($w) => $w->where('school_class_id', $request->school_class_id))
            ->when($request->filled('subject_id'), fn ($w) => $w->where('subject_id', $request->subject_id))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('assign_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('assign_date', '<=', $request->to))
            ->orderByDesc('assign_date');
        $rows = $q->paginate(25)->withQueryString();
        $stats = HomeworkEvaluation::whereIn('homework_id', $rows->pluck('id'))->selectRaw('homework_id, status, count(*) as c')->groupBy('homework_id', 'status')->get()->groupBy('homework_id');
        $opt = StudentQuery::filterOptions();
        $subjects = options('subjects');
        return view('admin.homework.report', compact('rows', 'stats', 'opt', 'subjects'));
    }
}
