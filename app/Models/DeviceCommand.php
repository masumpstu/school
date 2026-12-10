<?php

namespace App\Models;

class DeviceCommand extends TenantModel
{
    protected $table = 'device_commands';

    public function device() { return $this->belongsTo(Device::class, 'device_id'); }
}
