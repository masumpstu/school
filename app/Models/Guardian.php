<?php

namespace App\Models;

class Guardian extends TenantModel
{
    protected $table = 'guardians';

    public function students() { return $this->hasMany(Student::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function displayName(): string
    {
        return $this->guardian_name ?: ($this->father_name ?: ($this->mother_name ?: '—'));
    }

    public function primaryPhone(): ?string
    {
        return $this->guardian_phone ?: ($this->father_phone ?: $this->mother_phone);
    }
}
