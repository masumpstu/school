<?php

namespace App\Models;

class AdvanceSalary extends TenantModel
{
    protected $table = 'advance_salaries';

    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
