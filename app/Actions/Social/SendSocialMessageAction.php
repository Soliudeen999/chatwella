<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social;
use App\Services\Social\SocialService;

class SendSocialMessageAction
{
    /**
     * Send a message via the connected social platform.
     *
     * @param array<string, mixed> $options Extra payload (attachments, templates, etc.)
     *
     * @return array<string, mixed> Raw platform API response
     */
    public function execute(Social $social, string $recipientId, string $message, array $options = []): array
    {
        return SocialService::resolve($social->platform)
            ->sendMessage($social, $recipientId, $message, $options);
    }
}
