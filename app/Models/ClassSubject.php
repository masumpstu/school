<?php

namespace App\Models;

class ClassSubject extends TenantModel
{
    protected $table = 'class_subjects';

    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function studyGroup() { return $this->belongsTo(StudyGroup::class, 'study_group_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
