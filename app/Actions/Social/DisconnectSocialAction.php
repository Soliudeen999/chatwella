<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social;
use App\Services\Social\SocialService;

class DisconnectSocialAction
{
    public function execute(Social $social): void
    {
        SocialService::resolve($social->platform)->disconnect($social);
    }
}
