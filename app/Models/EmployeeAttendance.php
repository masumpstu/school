<?php

namespace App\Models;

class EmployeeAttendance extends TenantModel
{
    protected $table = 'employee_attendances';

    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
