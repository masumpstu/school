<?php

namespace App\Models;

class RolePermission extends TenantModel
{
    protected $casts = ['permissions' => 'array'];
    public function getCasts() { return ['permissions' => 'array']; }
}
