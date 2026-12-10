<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\MarkDistribution;

/** Bangladesh GPA-5 grading: subject grade from percentage, GPA with 4th subject bonus (point above 2). */
class Results
{
    public static function grades()
    {
        $t = app(\App\Support\Tenant::class);
        return $t->memo['grades'] ??= Grade::orderByDesc('min_mark')->get();
    }

    public static function gradeFor(float $percent): array
    {
        foreach (static::grades() as $g) {
            if ($percent >= (float) $g->min_mark) {
                return [$g->name, (float) $g->point];
            }
        }
        return ['F', 0.0];
    }

    public static function letterForGpa(float $gpa): string
    {
        foreach (static::grades()->sortByDesc('point') as $g) {
            if ($gpa >= (float) $g->point) {
                return $g->name;
            }
        }
        return 'F';
    }

    /** Components (with full & pass marks) for a class+subject; default single 100 mark component. */
    public static function components(int $classId, int $subjectId)
    {
        $d = MarkDistribution::with('markComponent')->where('school_class_id', $classId)->where('subject_id', $subjectId)->get();
        if ($d->isEmpty()) {
            return collect([(object) ['mark_component_id' => 0, 'code' => 'TOTAL', 'name' => __('Total'), 'full_marks' => 100, 'pass_marks' => 33]]);
        }
        return $d->map(fn ($x) => (object) ['mark_component_id' => $x->mark_component_id, 'code' => $x->markComponent?->short_code, 'name' => $x->markComponent?->name, 'full_marks' => (float) $x->full_marks, 'pass_marks' => (float) $x->pass_marks]);
    }

    /** Compute total/grade/point for one subject's component marks. */
    public static function evaluate($components, array $values, bool $absent): array
    {
        if ($absent) {
            return [0, 'F', 0.0];
        }
        $total = 0;
        $full = 0;
        $failed = false;
        foreach ($components as $c) {
            $v = (float) ($values[$c->mark_component_id] ?? 0);
            $total += $v;
            $full += $c->full_marks;
            if ($v < $c->pass_marks) {
                $failed = true;
            }
        }
        $pct = $full > 0 ? $total / $full * 100 : 0;
        [$g, $p] = static::gradeFor($pct);
        if ($failed) {
            [$g, $p] = ['F', 0.0];
        }
        return [round($total, 2), $g, $p];
    }

    /** Generate GPA, grade and merit positions for every student of an exam. */
    public static function generate(Exam $exam): int
    {
        $enrollments = Enrollment::with('student')->where('academic_session_id', $exam->academic_session_id)->where('school_class_id', $exam->school_class_id)
            ->when($exam->branch_id, fn ($q) => $q->where('branch_id', $exam->branch_id))->get()
            ->filter(fn ($e) => $e->student && $e->student->status === 'active');
        $marks = Mark::where('exam_id', $exam->id)->get()->groupBy('student_id');
        $results = [];
        foreach ($enrollments as $en) {
            $sm = $marks[$en->student_id] ?? collect();
            if ($sm->isEmpty()) {
                continue;
            }
            $types = EnrollmentSubject::where('enrollment_id', $en->id)->pluck('subject_type', 'subject_id');
            $points = 0;
            $count = 0;
            $fails = 0;
            $bonus = 0;
            $total = 0;
            foreach ($sm as $m) {
                $total += (float) $m->total;
                $type = $types[$m->subject_id] ?? 'compulsory';
                if ($type === 'fourth') {
                    $bonus += max(0, (float) $m->point - 2);
                    continue;
                }
                $count++;
                $points += (float) $m->point;
                if ($m->grade === 'F') {
                    $fails++;
                }
            }
            $gpa = $count ? min(5, ($points + $bonus) / $count) : 0;
            if ($fails > 0) {
                $gpa = 0;
            }
            $results[] = ['en' => $en, 'total' => round($total, 2), 'gpa' => round($gpa, 2), 'fails' => $fails];
        }
        usort($results, fn ($a, $b) => [$a['fails'] > 0, -$a['gpa'], -$a['total']] <=> [$b['fails'] > 0, -$b['gpa'], -$b['total']]);
        $sectionPos = [];
        foreach ($results as $i => $r) {
            $sec = $r['en']->section_id ?? 0;
            $sectionPos[$sec] = ($sectionPos[$sec] ?? 0) + 1;
            ExamResult::updateOrCreate(['exam_id' => $exam->id, 'student_id' => $r['en']->student_id], [
                'enrollment_id' => $r['en']->id, 'total_marks' => $r['total'], 'gpa' => $r['gpa'],
                'grade' => $r['fails'] ? 'F' : static::letterForGpa($r['gpa']), 'failed_subjects' => $r['fails'],
                'class_position' => $i + 1, 'section_position' => $sectionPos[$sec], 'status' => $r['fails'] ? 'fail' : 'pass',
            ]);
        }
        return count($results);
    }
}
