<?php

namespace App\Models;

class Backup extends TenantModel
{
    protected $table = 'backups';

    protected $casts = ['groups' => 'array'];
}
