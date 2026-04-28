<?php

declare(strict_types=1);

namespace App\Enums\Social;

use App\Utils\Traits\HasEnumHelpers;

enum SocialType: string
{
    use HasEnumHelpers;

    case Account = 'account';
    case Page = 'page';
}
