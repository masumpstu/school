<?php

namespace App\Models;

class DeviceLog extends TenantModel
{
    public function device() { return $this->belongsTo(Device::class, 'device_id'); }
}
