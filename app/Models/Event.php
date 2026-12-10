<?php

namespace App\Models;

class Event extends TenantModel
{
    protected $table = 'events';

    public function eventType() { return $this->belongsTo(EventType::class, 'event_type_id'); }
}
