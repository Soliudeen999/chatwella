<?php

declare(strict_types=1);

namespace App\Enums\Invite;

use App\Utils\Traits\HasEnumHelpers;

enum InviteStatus: string
{
    use HasEnumHelpers;

    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case DECLINED = 'declined';
}
