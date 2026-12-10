<?php

namespace App\Models;

class HomeworkEvaluation extends TenantModel
{
    public function homework() { return $this->belongsTo(Homework::class, 'homework_id'); }
    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
}
