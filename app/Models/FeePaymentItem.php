<?php

namespace App\Models;

class FeePaymentItem extends TenantModel
{
    protected $table = 'fee_payment_items';

    public function invoice() { return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id'); }
}
