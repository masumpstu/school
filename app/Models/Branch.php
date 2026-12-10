<?php

namespace App\Models;

class Branch extends TenantModel
{
    public function getCasts() { return ['is_active' => 'boolean']; }
}
