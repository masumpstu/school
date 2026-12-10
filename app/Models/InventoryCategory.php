<?php

namespace App\Models;

class InventoryCategory extends TenantModel
{
    protected $table = 'inventory_categories';

    public function parent() { return $this->belongsTo(InventoryCategory::class, 'parent_id'); }
}
