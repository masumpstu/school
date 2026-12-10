<?php

namespace App\Models;

class Employee extends TenantModel
{
    protected $table = 'employees';

    public function user() { return $this->belongsTo(User::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function designation() { return $this->belongsTo(Designation::class); }
    public function dutyShift() { return $this->belongsTo(DutyShift::class); }
    public function salaryTemplate() { return $this->belongsTo(SalaryTemplate::class); }

    public function photoUrl(): string
    {
        return $this->photo ? upload_url($this->photo) : avatar_url($this->name);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function scopeTeachers($q) { return $q->where('is_teacher', true); }
    public function scopeActive($q) { return $q->where('status', 'active'); }
}
