<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Http\Request;

/** Student list joined with their (primary) enrollment, filterable by branch/session/class/section/group/shift. */
class StudentQuery
{
    public static function make(Request $request, bool $primaryOnly = true)
    {
        $q = Student::query()
            ->join('enrollments as e', 'e.student_id', '=', 'students.id')
            ->where('e.institute_id', tid())
            ->select('students.*', 'e.id as enrollment_id', 'e.school_class_id', 'e.section_id', 'e.roll', 'e.branch_id',
                'e.study_group_id', 'e.academic_session_id', 'e.shift_id', 'e.is_primary');
        if ($primaryOnly && ! $request->filled('academic_session_id')) {
            $q->where('e.is_primary', true);
        }
        foreach (['branch_id', 'academic_session_id', 'school_class_id', 'section_id', 'study_group_id', 'shift_id'] as $f) {
            if ($request->filled($f)) {
                $q->where('e.'.$f, $request->input($f));
            }
        }
        foreach (['gender', 'religion', 'blood_group'] as $f) {
            if ($request->filled($f)) {
                $q->where('students.'.$f, $request->input($f));
            }
        }
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('students.name', 'like', "%$s%")->orWhere('students.name_bn', 'like', "%$s%")
                ->orWhere('students.sid', 'like', "%$s%")->orWhere('students.phone', 'like', "%$s%")->orWhere('e.roll', $s));
        }
        return $q;
    }

    public static function sorted($q)
    {
        return $q->orderBy('e.school_class_id')->orderBy('e.section_id')->orderByRaw('CAST(e.roll AS UNSIGNED)')->orderBy('students.name');
    }

    /** Common dropdown data for filter bars. */
    public static function filterOptions(): array
    {
        return [
            'branches' => options('branches'),
            'sessions' => options('academic_sessions'),
            'classes' => \App\Models\SchoolClass::orderBy('sort_order')->orderBy('numeric_name')->get(),
            'sections' => \App\Models\Section::orderBy('name')->get(),
            'groups' => options('study_groups'),
            'shifts' => options('shifts'),
        ];
    }
}
