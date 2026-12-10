<?php

namespace App\Models;

class OnlineAdmission extends TenantModel
{
    protected $table = 'online_admissions';

    public function academicSession() { return $this->belongsTo(AcademicSession::class, 'academic_session_id'); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function studyGroup() { return $this->belongsTo(StudyGroup::class, 'study_group_id'); }
    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
}
