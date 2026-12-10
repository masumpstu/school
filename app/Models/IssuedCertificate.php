<?php

namespace App\Models;

class IssuedCertificate extends TenantModel
{
    public function certificateTemplate() { return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id'); }
}
