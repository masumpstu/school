<?php

namespace App\Models;

class MarkDistribution extends TenantModel
{
    protected $table = 'mark_distributions';

    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function subject() { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function markComponent() { return $this->belongsTo(MarkComponent::class, 'mark_component_id'); }
}
