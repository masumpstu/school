<?php

namespace App\Models;

class StudentAttendance extends TenantModel
{
    public function student() { return $this->belongsTo(Student::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
}
