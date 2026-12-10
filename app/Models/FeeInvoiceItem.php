<?php

namespace App\Models;

class FeeInvoiceItem extends TenantModel
{
    protected $table = 'fee_invoice_items';

    public function feeType() { return $this->belongsTo(FeeType::class); }
}
