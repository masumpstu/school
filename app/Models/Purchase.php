<?php

namespace App\Models;

class Purchase extends TenantModel
{
    protected $table = 'purchases';

    public function supplier() { return $this->belongsTo(Supplier::class, 'supplier_id'); }
    public function store() { return $this->belongsTo(Store::class, 'store_id'); }
}
