<?php

namespace App\Models;

class LeaveApplication extends TenantModel
{
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
    public function leaveCategory() { return $this->belongsTo(LeaveCategory::class, 'leave_category_id'); }
}
