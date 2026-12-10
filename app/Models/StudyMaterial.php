<?php

namespace App\Models;

class StudyMaterial extends TenantModel
{
    protected $table = 'study_materials';

    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
}
