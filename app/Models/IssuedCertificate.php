<?php

namespace App\Models;

class IssuedCertificate extends TenantModel
{
    protected $table = 'issued_certificates';

    public function certificateTemplate() { return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id'); }
}
