<?php

namespace App\Models;

class TransportAssign extends TenantModel
{
    protected $table = 'transport_assigns';

    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
    public function vehicle() { return $this->belongsTo(Vehicle::class, 'vehicle_id'); }
    public function transportRoute() { return $this->belongsTo(TransportRoute::class, 'transport_route_id'); }
    public function stoppage() { return $this->belongsTo(Stoppage::class, 'stoppage_id'); }
}
