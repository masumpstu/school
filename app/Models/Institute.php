<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Institute extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'date',
        'subscription_ends_at' => 'date',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function setting(string $key, $default = null)
    {
        return data_get($this->settings ?? [], $key, $default);
    }

    public function putSettings(array $values): void
    {
        $s = $this->settings ?? [];
        foreach ($values as $k => $v) {
            data_set($s, $k, $v);
        }
        $this->settings = $s;
        $this->save();
    }

    public function logoUrl(): string
    {
        return $this->logo ? upload_url($this->logo) : asset('images/logo.svg');
    }

    public function expiresAt()
    {
        return $this->subscription_ends_at ?? $this->trial_ends_at;
    }

    public function isExpired(): bool
    {
        $e = $this->expiresAt();
        return $e && $e->endOfDay()->isPast();
    }

    public function onTrial(): bool
    {
        return ! $this->subscription_ends_at && $this->trial_ends_at && ! $this->isExpired();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
