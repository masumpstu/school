<?php

namespace App\Models;

class SalaryPayment extends TenantModel
{
    protected $table = 'salary_payments';

    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
    public function account() { return $this->belongsTo(Account::class, 'account_id'); }
}
