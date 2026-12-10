<?php

namespace App\Models;

class HostelAllocation extends TenantModel
{
    protected $table = 'hostel_allocations';

    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
    public function hostelRoom() { return $this->belongsTo(HostelRoom::class, 'hostel_room_id'); }
}
