<?php

declare(strict_types=1);

namespace App\Utils\Traits;

use Illuminate\Support\Str;

trait HasSpecialID
{
    /**
     * Automatically boot when trait is used in a model.
     */
    protected static function bootHasSpecialID(): void
    {
        static::creating(function ($model): void {
            $field = $model->getSpecialIdFieldName();

            if (empty($model->{$field})) {
                $model->{$field} = static::generateID($field);
            }
        });
    }

    /**
     * Generate unique ID.
     *
     * @param null|mixed $prefix
     */
    protected static function generateID(string $field_name, $prefix = null): string
    {
        $uuid = $prefix ?? strtoupper(Str::random(10));

        if (static::where($field_name, $uuid)->exists()) {
            return static::generateID($field_name, $prefix);
        }

        return $uuid;
    }

    public function getSpecialIdFieldName(): string
    {
        return 'special_id';
    }
}
