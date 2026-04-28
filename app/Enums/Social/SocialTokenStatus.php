<?php

declare(strict_types=1);

namespace App\Enums\Social;

use App\Utils\Traits\HasEnumHelpers;

enum SocialTokenStatus: string
{
    use HasEnumHelpers;

    case Active = 'active';
    case Expired = 'expired';
}
