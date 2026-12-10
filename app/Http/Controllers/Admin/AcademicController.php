<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassRoutine;
use App\Support\StudentQuery;
use Illuminate\Http\Request;

class AcademicController extends Controller
{
    public function routine(Request $request)
    {
        $u = $request->user();
        $mine = $request->boolean('mine') || $u->role === 'teacher';
        $q = ClassRoutine::with('schoolClass', 'section', 'subject', 'employee')
            ->when($mine && $u->employee, fn ($w) => $w->where('employee_id', $u->employee->id))
            ->when(! $mine && $request->filled('school_class_id'), fn ($w) => $w->where('school_class_id', $request->school_class_id))
            ->when(! $mine && $request->filled('section_id'), fn ($w) => $w->where('section_id', $request->section_id))
            ->orderBy('start_time');
        $rows = ($mine || $request->filled('school_class_id')) ? $q->get() : collect();
        $days = array_keys(enum_options('day'));
        $slots = $rows->map(fn ($r) => substr($r->start_time, 0, 5).'-'.substr($r->end_time, 0, 5))->unique()->sort()->values();
        $grid = [];
        foreach ($rows as $r) {
            $grid[$r->day][substr($r->start_time, 0, 5).'-'.substr($r->end_time, 0, 5)][] = $r;
        }
        $opt = StudentQuery::filterOptions();
        return view('admin.academic.routine', compact('rows', 'days', 'slots', 'grid', 'opt', 'mine'));
    }
}
