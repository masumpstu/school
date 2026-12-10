<?php

namespace App\Models;

class LiveClass extends TenantModel
{
    protected $table = 'live_classes';

    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function section() { return $this->belongsTo(Section::class, 'section_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
