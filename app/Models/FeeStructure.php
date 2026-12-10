<?php

namespace App\Models;

class FeeStructure extends TenantModel
{
    protected $table = 'fee_structures';

    public function academicSession() { return $this->belongsTo(AcademicSession::class, 'academic_session_id'); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function studyGroup() { return $this->belongsTo(StudyGroup::class, 'study_group_id'); }
    public function feeType() { return $this->belongsTo(FeeType::class, 'fee_type_id'); }
}
