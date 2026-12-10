<?php

namespace App\Models;

class Campaign extends TenantModel
{
    protected $casts = ['audience' => 'array'];

    public function logs() { return $this->hasMany(MessageLog::class); }
}
