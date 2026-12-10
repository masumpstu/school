<?php

namespace App\Models;

class SaleItem extends TenantModel
{
    public function sale() { return $this->belongsTo(Sale::class, 'sale_id'); }
    public function product() { return $this->belongsTo(Product::class, 'product_id'); }
}
