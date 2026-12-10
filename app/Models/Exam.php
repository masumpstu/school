<?php

namespace App\Models;

class Exam extends TenantModel
{
    protected $table = 'exams';

    public function academicSession() { return $this->belongsTo(AcademicSession::class, 'academic_session_id'); }
    public function examTerm() { return $this->belongsTo(ExamTerm::class, 'exam_term_id'); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
}
