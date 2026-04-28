<?php

declare(strict_types=1);

namespace App\Utils\Traits;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('current_business', function (Builder $builder): void {
            $businessId = current_business('id');

            if ($businessId !== null) {
                $builder->where($builder->qualifyColumn('business_id'), $businessId);
            }
        });

        static::creating(function (Model $model): void {
            $model->business_id ??= current_business('id');
        });

        static::saving(function (Model $model): void {
            $model->business_id ??= current_business('id');
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withDefault();
    }

    public function scopeForCurrentBusiness(Builder $query): Builder
    {
        $businessId = current_business('id');

        return $businessId === null
            ? $query
            : $query->where($query->qualifyColumn('business_id'), $businessId);
    }
}
