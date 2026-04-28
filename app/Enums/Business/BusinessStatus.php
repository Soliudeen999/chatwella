<?php

declare(strict_types=1);

namespace App\Enums\Business;

use App\Utils\Traits\HasEnumHelpers;

enum BusinessStatus: string
{
    use HasEnumHelpers;

    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
}
