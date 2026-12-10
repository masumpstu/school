<?php

namespace App\Models;

class Issue extends TenantModel
{
    protected $table = 'issues';

    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
