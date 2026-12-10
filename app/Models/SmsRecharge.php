<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Not tenant-scoped globally because the super admin manages all recharges. */
class SmsRecharge extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['approved_at' => 'datetime'];

    public function institute() { return $this->belongsTo(Institute::class); }
    public function package() { return $this->belongsTo(SmsPackage::class, 'sms_package_id'); }
}
