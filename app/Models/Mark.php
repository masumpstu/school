<?php

namespace App\Models;

class Mark extends TenantModel
{
    protected $table = 'marks';

    protected $casts = ['components' => 'array'];

    public function student() { return $this->belongsTo(Student::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function exam() { return $this->belongsTo(Exam::class); }
}
