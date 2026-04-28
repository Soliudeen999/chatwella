<?php

declare(strict_types=1);

namespace App\Enums\User;

use App\Utils\Traits\HasEnumHelpers;

enum UserRole: string
{
    use HasEnumHelpers;

    case OWNER = 'owner';
    case ADMIN = 'admin';
    case STAFF = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'Owner',
            self::ADMIN => 'Admin',
            self::STAFF => 'Staff',
        };
    }
}
