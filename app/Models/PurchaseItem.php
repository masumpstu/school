<?php

namespace App\Models;

class PurchaseItem extends TenantModel
{
    public function purchase() { return $this->belongsTo(Purchase::class, 'purchase_id'); }
    public function product() { return $this->belongsTo(Product::class, 'product_id'); }
}
