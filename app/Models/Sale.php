<?php

namespace App\Models;

class Sale extends TenantModel
{
    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }
}
