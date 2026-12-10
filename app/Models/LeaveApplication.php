<?php

namespace App\Models;

class LeaveApplication extends TenantModel
{
    protected $table = 'leave_applications';

    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
    public function leaveCategory() { return $this->belongsTo(LeaveCategory::class, 'leave_category_id'); }
}
