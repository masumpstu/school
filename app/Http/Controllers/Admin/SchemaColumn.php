<?php

namespace App\Http\Controllers\Admin;

use App\Support\SchemaSpec;

class SchemaColumn
{
    public static function nullable(string $table, string $col): bool
    {
        $c = SchemaSpec::columns($table)[$col] ?? null;
        return $c ? $c['nullable'] : true;
    }

    public static function default(string $table, string $col)
    {
        $c = SchemaSpec::columns($table)[$col] ?? null;
        if (! $c) {
            return null;
        }
        if ($c['default'] !== null) {
            return $c['default'];
        }
        return in_array($c['type'], ['i', 'u', 'd'], true) ? 0 : ($c['type'] === 'b' ? false : '');
    }
}
