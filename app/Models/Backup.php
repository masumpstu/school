<?php

namespace App\Models;

class Backup extends TenantModel
{
    protected $casts = ['groups' => 'array'];
}
