<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\BusinessUser;

if (! function_exists('set_current_business_id')) {
    function set_current_business_id(?int $businessId): void
    {
        app()->instance('currentBusinessId', $businessId);

        if (app()->bound('Business')) {
            app()->forgetInstance('Business');
        }

        if (app()->bound('BusinessUser')) {
            app()->forgetInstance('BusinessUser');
        }
    }
}

if (! function_exists('current_business')) {
    function current_business(string|array $attribute = []): mixed
    {
        /** @var ?Business $business */
        $business = app('Business');

        if (empty($attribute) || ! $business) {
            return $business;
        }

        if (is_array($attribute)) {
            return $business->only($attribute);
        }

        $attributes = explode('.', $attribute);

        foreach ($attributes as $attr) {
            $business = $business?->{$attr};

            if ($business === null) {
                break;
            }
        }

        return $business;
    }
}

if (! function_exists('current_business_user')) {
    function current_business_user(string|array $attribute = []): mixed
    {
        /** @var ?BusinessUser $businessUser */
        $businessUser = app('BusinessUser');

        if (empty($attribute) || ! $businessUser) {
            return $businessUser;
        }

        if (is_array($attribute)) {
            return $businessUser->only($attribute);
        }

        $attributes = explode('.', $attribute);

        foreach ($attributes as $attr) {
            $businessUser = $businessUser?->{$attr};

            if ($businessUser === null) {
                break;
            }
        }

        if ($businessUser instanceof BackedEnum) {
            return $businessUser->value;
        }

        return $businessUser;
    }
}
