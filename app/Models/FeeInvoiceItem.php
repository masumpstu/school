<?php

namespace App\Models;

class FeeInvoiceItem extends TenantModel
{
    public function feeType() { return $this->belongsTo(FeeType::class); }
}
