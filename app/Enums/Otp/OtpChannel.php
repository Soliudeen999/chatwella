<?php

declare(strict_types=1);

namespace App\Enums\Otp;

use App\Utils\Traits\HasEnumHelpers;

enum OtpChannel: string
{
    use HasEnumHelpers;

    case MAIL = 'mail';
    case SMS = 'sms';
    case WHATSAPP = 'whatsapp';
    case PUSH_NOTIFICATION = 'push_notification';
}
