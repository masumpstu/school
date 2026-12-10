<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;

abstract class TenantModel extends Model
{
    use BelongsToInstitute;

    protected $guarded = ['id', 'institute_id'];

    /**
     * Eloquent caches guardable columns per class; Record serves many tables, so the cache would
     * silently drop attributes. Only id / institute_id are protected, everything else is validated input.
     */
    protected function isGuardableColumn($key)
    {
        return true;
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function getCasts()
    {
        $casts = parent::getCasts();
        foreach (\App\Support\SchemaSpec::columns($this->getTable()) as $name => $c) {
            if (isset($casts[$name])) {
                continue;
            }
            $casts[$name] = match ($c['type']) {
                'b' => 'boolean',
                'ts' => 'datetime',
                'd' => 'decimal:2',
                default => null,
            };
            if ($casts[$name] === null) {
                unset($casts[$name]);
            }
        }
        return $casts;
    }
}
