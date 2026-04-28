<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\User\UserRole;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BusinessUser extends Pivot
{
    protected $table = 'business_user';

    protected $casts = [
        'is_owner' => 'boolean',
        'role' => UserRole::class,
    ];
}
