<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social;
use App\Services\Social\SocialService;

class RefreshSocialTokenAction
{
    /**
     * Refresh the access token for the given Social record.
     *
     * Returns true on success, false when the refresh token is also expired.
     */
    public function execute(Social $social): bool
    {
        return SocialService::resolve($social->platform)->refreshToken($social);
    }
}
