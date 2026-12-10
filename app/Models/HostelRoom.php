<?php

namespace App\Models;

class HostelRoom extends TenantModel
{
    protected $table = 'hostel_rooms';

    public function hostel() { return $this->belongsTo(Hostel::class, 'hostel_id'); }
    public function roomType() { return $this->belongsTo(RoomType::class, 'room_type_id'); }
}
