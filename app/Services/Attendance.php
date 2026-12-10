<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentAttendance;

class Attendance
{
    /** Send SMS to guardians of absent students (only once per day per student). */
    public static function notifyAbsent(string $date, array $studentIds): int
    {
        if (! tsetting('attendance.absent_sms', false) || ! $studentIds) {
            return 0;
        }
        $tpl = tsetting('attendance.absent_template', 'Dear Parent, your child {name} (Roll {roll}) is absent today {date}. - {institute}');
        $rows = StudentAttendance::with('student.guardian', 'student.enrollment')
            ->whereIn('student_id', $studentIds)->where('date', $date)->where('status', 'A')->where('sms_sent', false)->get();
        $recipients = [];
        foreach ($rows as $a) {
            $s = $a->student;
            $phone = $s?->guardian?->primaryPhone() ?: $s?->phone;
            if (! $phone) {
                continue;
            }
            $recipients[] = ['phone' => $phone, 'name' => $s->name, 'message' => Sms::fill($tpl, [
                'name' => $s->name, 'roll' => $s->enrollment?->roll, 'date' => \Carbon\Carbon::parse($date)->format('d-m-Y'),
            ])];
            $a->update(['sms_sent' => true]);
        }
        [$q] = Sms::queue($recipients, null, 'absent');
        return $q;
    }
}
