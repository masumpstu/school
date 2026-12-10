<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Tenant scoping: every query is automatically limited to the current institute
 * and every new row is stamped with the current institute_id.
 */
trait BelongsToInstitute
{
    public static function bootBelongsToInstitute(): void
    {
        static::addGlobalScope('institute', function (Builder $builder) {
            $id = app(\App\Support\Tenant::class)->id();
            if ($id) {
                $builder->where($builder->getModel()->getTable().'.institute_id', $id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->institute_id)) {
                $model->institute_id = app(\App\Support\Tenant::class)->id();
            }
        });
    }

    public function institute()
    {
        return $this->belongsTo(\App\Models\Institute::class);
    }
}
