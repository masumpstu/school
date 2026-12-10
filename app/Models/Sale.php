<?php

namespace App\Models;

class Sale extends TenantModel
{
    protected $table = 'sales';

    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }
}
