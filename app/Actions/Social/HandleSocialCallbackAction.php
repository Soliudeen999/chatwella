<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Enums\Social\SocialPlatform;
use App\Services\Social\SocialService;

class HandleSocialCallbackAction
{
    /**
     * Handle the OAuth callback for the given platform and persist the Social record.
     *
     * The webhook subscription will be automatically triggered by the SocialCreated event
     * when the Social record is created (see SocialObserver::created).
     *
     * @param array<string, mixed> $payload Raw callback query params (code, state, etc.)
     *
     * @return array<string, mixed>
     */
    public function execute(string $platform, array $payload): array
    {
        $platformEnum = SocialPlatform::from(strtolower($platform));

        $callbackData = SocialService::resolve($platformEnum)->handleCallback($payload);

        return $callbackData;
    }
}
