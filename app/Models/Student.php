<?php

namespace App\Models;

class Student extends TenantModel
{
    protected $table = 'students';

    public function guardian() { return $this->belongsTo(Guardian::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function attendances() { return $this->hasMany(StudentAttendance::class); }
    public function invoices() { return $this->hasMany(FeeInvoice::class); }
    public function payments() { return $this->hasMany(FeePayment::class); }

    public function enrollment()
    {
        return $this->hasOne(Enrollment::class)->where('is_primary', true)->orderByDesc('id');
    }

    public function photoUrl(): string
    {
        return $this->photo ? upload_url($this->photo) : avatar_url($this->name);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function totalDue(): float
    {
        return (float) $this->invoices()->sum('due');
    }

    public function scopeActive($q) { return $q->where('status', 'active'); }
}
