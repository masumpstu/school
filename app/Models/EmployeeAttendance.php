<?php

namespace App\Models;

class EmployeeAttendance extends TenantModel
{
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
