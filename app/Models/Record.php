<?php

namespace App\Models;

/**
 * Generic tenant model used by the CRUD engine for simple tables.
 * Usage: Record::for('books')->where(...)
 */
class Record extends TenantModel
{
    public static function for(string $table)
    {
        $m = new static();
        $m->setTable($table);
        return $m->newQuery();
    }

    public static function make(string $table): static
    {
        $m = new static();
        $m->setTable($table);
        return $m;
    }
}
