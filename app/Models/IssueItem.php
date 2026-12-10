<?php

namespace App\Models;

class IssueItem extends TenantModel
{
    public function issue() { return $this->belongsTo(Issue::class, 'issue_id'); }
    public function product() { return $this->belongsTo(Product::class, 'product_id'); }
}
