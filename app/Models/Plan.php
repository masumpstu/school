<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2'];
}
