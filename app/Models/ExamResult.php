<?php

namespace App\Models;

class ExamResult extends TenantModel
{
    protected $table = 'exam_results';

    public function exam() { return $this->belongsTo(Exam::class, 'exam_id'); }
    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
    public function enrollment() { return $this->belongsTo(Enrollment::class, 'enrollment_id'); }
}
