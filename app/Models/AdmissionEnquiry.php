<?php

namespace App\Models;

class AdmissionEnquiry extends TenantModel
{
    protected $table = 'admission_enquiries';

    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
}
