<?php

namespace App\Models;

class Enrollment extends TenantModel
{
    protected $table = 'enrollments';

    public function student() { return $this->belongsTo(Student::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function academicSession() { return $this->belongsTo(AcademicSession::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function studyGroup() { return $this->belongsTo(StudyGroup::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
    public function subjects() { return $this->hasMany(EnrollmentSubject::class); }

    public function label(): string
    {
        return trim(($this->schoolClass?->name ?? '').' '.($this->section?->name ? '- '.$this->section->name : ''));
    }
}
