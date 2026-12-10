<?php

namespace App\Models;

class Product extends TenantModel
{
    protected $table = 'products';

    public function inventoryCategory() { return $this->belongsTo(InventoryCategory::class, 'inventory_category_id'); }
    public function subCategory() { return $this->belongsTo(InventoryCategory::class, 'sub_category_id'); }
    public function brand() { return $this->belongsTo(Brand::class, 'brand_id'); }
    public function unit() { return $this->belongsTo(Unit::class, 'unit_id'); }
}
