<?php

namespace App\Models;

class HostelRoom extends TenantModel
{
    public function hostel() { return $this->belongsTo(Hostel::class, 'hostel_id'); }
    public function roomType() { return $this->belongsTo(RoomType::class, 'room_type_id'); }
}
