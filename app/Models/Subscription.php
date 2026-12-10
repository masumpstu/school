<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['starts_at' => 'date', 'ends_at' => 'date'];

    public function institute() { return $this->belongsTo(Institute::class); }
    public function plan() { return $this->belongsTo(Plan::class); }
}
