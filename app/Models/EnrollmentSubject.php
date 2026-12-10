<?php

namespace App\Models;

class EnrollmentSubject extends TenantModel
{
    public function enrollment() { return $this->belongsTo(Enrollment::class, 'enrollment_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
}
