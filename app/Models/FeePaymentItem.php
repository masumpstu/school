<?php

namespace App\Models;

class FeePaymentItem extends TenantModel
{
    public function invoice() { return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id'); }
}
