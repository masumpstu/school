<?php

namespace App\Models;

class ExamSchedule extends TenantModel
{
    protected $table = 'exam_schedules';

    public function exam() { return $this->belongsTo(Exam::class, 'exam_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function examHall() { return $this->belongsTo(ExamHall::class, 'exam_hall_id'); }
}
