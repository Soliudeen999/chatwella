<?php

declare(strict_types=1);

namespace App\Enums\User;

use App\Utils\Traits\HasEnumHelpers;

enum UserStatus: string
{
    use HasEnumHelpers;

    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case SUSPENDED = 'suspended';
}
