<?php

declare(strict_types=1);

namespace App\Enums\Social;

use App\Utils\Traits\HasEnumHelpers;

enum SocialPlatform: string
{
    use HasEnumHelpers;

    case Facebook = 'facebook';
    case Instagram = 'instagram';
    case TikTok = 'tiktok';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Facebook => 'Facebook',
            self::Instagram => 'Instagram',
            self::TikTok => 'TikTok',
            self::WhatsApp => 'WhatsApp',
        };
    }

    /** Platforms that support sending messages via the social inbox */
    public function supportsMessaging(): bool
    {
        return match ($this) {
            self::Facebook => true,
            self::Instagram => true,
            self::TikTok => false,
            self::WhatsApp => true,
        };
    }

    public function supportsScheduling(): bool
    {
        return match ($this) {
            self::Facebook => true,
            self::Instagram => true,
            self::TikTok => false,
            self::WhatsApp => false,
        };
    }

    public function hasPages(): bool
    {
        return match ($this) {
            self::Facebook => true,
            self::Instagram => false,
            self::TikTok => false,
            self::WhatsApp => false,
        };
    }
}
