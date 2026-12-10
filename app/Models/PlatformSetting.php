<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $guarded = ['id'];

    public static function get(string $key, $default = null)
    {
        try {
            static::$cache ??= static::query()->pluck('value', 'key')->all();
        } catch (\Throwable $e) {
            return $default;
        }
        return static::$cache[$key] ?? $default;
    }

    protected static ?array $cache = null;

    public static function flush(): void
    {
        static::$cache = null;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::$cache = null;
    }
}
