<?php

namespace App\Models;

class MessageLog extends TenantModel
{
    public function campaign() { return $this->belongsTo(Campaign::class, 'campaign_id'); }
}
