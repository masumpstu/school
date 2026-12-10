<?php

namespace App\Models;

class StudyMaterial extends TenantModel
{
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
}
