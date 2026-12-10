<?php

namespace App\Support;

/** Parses database/schema/tables.php into column definitions. */
class SchemaSpec
{
    protected static ?array $cache = null;

    public static function all(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }
        $raw = require base_path('database/schema/tables.php');
        $out = [];
        foreach ($raw as $table => $spec) {
            $cols = [];
            foreach (array_filter(array_map('trim', explode(',', $spec))) as $def) {
                [$name, $rest] = array_map('trim', explode(':', $def, 2));
                $default = null;
                if (str_contains($rest, '=')) {
                    [$rest, $default] = explode('=', $rest, 2);
                }
                $nullable = str_ends_with($rest, '?');
                $type = rtrim($rest, '?');
                if ($type === 'b' && $default !== null) {
                    $default = (bool) $default;
                }
                $cols[$name] = ['name' => $name, 'type' => $type, 'nullable' => $nullable, 'default' => $default];
            }
            $out[$table] = $cols;
        }
        return static::$cache = $out;
    }

    public static function columns(string $table): array
    {
        return static::all()[$table] ?? [];
    }

    public static function tenantTables(): array
    {
        return array_merge(['branches', 'users', 'role_permissions', 'sms_recharges', 'subscriptions'], array_keys(static::all()));
    }
}
