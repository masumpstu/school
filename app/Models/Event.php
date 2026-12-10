<?php

namespace App\Models;

class Event extends TenantModel
{
    public function eventType() { return $this->belongsTo(EventType::class, 'event_type_id'); }
}
