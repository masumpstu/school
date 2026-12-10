<?php

namespace App\Models;

class FeePayment extends TenantModel
{
    public function student() { return $this->belongsTo(Student::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function items() { return $this->hasMany(FeePaymentItem::class); }
    public function collector() { return $this->belongsTo(User::class, 'collected_by'); }
    public function account() { return $this->belongsTo(Account::class); }
}
