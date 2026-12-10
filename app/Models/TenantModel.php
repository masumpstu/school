<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;

abstract class TenantModel extends Model
{
    use BelongsToInstitute;

    protected $guarded = ['id', 'institute_id'];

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
