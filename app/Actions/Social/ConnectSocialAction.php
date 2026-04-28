<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Enums\Social\SocialPlatform;
use App\Services\Social\SocialService;

class ConnectSocialAction
{
    /**
     * Return the OAuth redirect URL for the given platform.
     *
     * @param array<string, mixed> $data Must include 'platform'. May include 'connected_by', 'redirect_uri', 'mobile'.
     */
    public function execute(array $data): string
    {
        $platform = SocialPlatform::from($data['platform']);

        return SocialService::resolve($platform)->getConnectionUrl($data);
    }
}
