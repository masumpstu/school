<?php

namespace App\Models;

class Transaction extends TenantModel
{
    protected $table = 'transactions';

    public function account() { return $this->belongsTo(Account::class, 'account_id'); }
    public function voucherHead() { return $this->belongsTo(VoucherHead::class, 'voucher_head_id'); }
}
