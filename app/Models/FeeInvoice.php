<?php

namespace App\Models;

class FeeInvoice extends TenantModel
{
    protected $table = 'fee_invoices';

    public function student() { return $this->belongsTo(Student::class); }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function items() { return $this->hasMany(FeeInvoiceItem::class); }

    public function recalc(): void
    {
        $this->due = max(0, round($this->total - $this->discount + $this->fine - $this->paid, 2));
        $this->status = $this->due <= 0 ? 'paid' : ($this->paid > 0 ? 'partial' : 'unpaid');
        $this->save();
    }
}
