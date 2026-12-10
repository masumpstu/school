<?php

namespace App\Models;

class Section extends TenantModel
{
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
}
