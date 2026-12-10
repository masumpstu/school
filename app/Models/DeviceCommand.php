<?php

namespace App\Models;

class DeviceCommand extends TenantModel
{
    public function device() { return $this->belongsTo(Device::class, 'device_id'); }
}
