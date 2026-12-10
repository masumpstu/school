<?php

namespace App\Models;

class ClassRoutine extends TenantModel
{
    protected $table = 'class_routines';

    public function academicSession() { return $this->belongsTo(AcademicSession::class, 'academic_session_id'); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function section() { return $this->belongsTo(Section::class, 'section_id'); }
    public function shift() { return $this->belongsTo(Shift::class, 'shift_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
