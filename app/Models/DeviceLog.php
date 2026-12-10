<?php

namespace App\Models;

class DeviceLog extends TenantModel
{
    protected $table = 'device_logs';

    public function device() { return $this->belongsTo(Device::class, 'device_id'); }
}
