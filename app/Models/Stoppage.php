<?php

namespace App\Models;

class Stoppage extends TenantModel
{
    protected $table = 'stoppages';

    public function transportRoute() { return $this->belongsTo(TransportRoute::class, 'transport_route_id'); }
}
