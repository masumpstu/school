<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $guarded = ['id'];

    public static function get(string $key, $default = null)
    {
        static $cache = null;
        try {
            $cache ??= static::query()->pluck('value', 'key')->all();
        } catch (\Throwable $e) {
            return $default;
        }
        return $cache[$key] ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
