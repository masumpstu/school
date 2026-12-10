<?php

namespace App\Models;

class MessageLog extends TenantModel
{
    protected $table = 'message_logs';

    public function campaign() { return $this->belongsTo(Campaign::class, 'campaign_id'); }
}
