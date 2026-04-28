<?php

declare(strict_types=1);

namespace App\Enums\Otp;

use App\Utils\Traits\HasEnumHelpers;

enum OtpType: string
{
    use HasEnumHelpers;

    case GENERAL = 'general';
    case PASSWORD_RESET = 'password_reset';
    case TWO_FACTOR_AUTH = 'two_factor_auth';
    case EMAIL_VERIFICATION = 'email_verification';

    public function getExpiryTime(): int
    {
        return match ($this) {
            self::GENERAL => 10,
            self::PASSWORD_RESET => 15,
            self::TWO_FACTOR_AUTH => 5,
            self::EMAIL_VERIFICATION => 60,
        };
    }
}
