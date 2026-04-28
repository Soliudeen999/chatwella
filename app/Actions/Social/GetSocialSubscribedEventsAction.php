<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Exceptions\DisplayableException;
use App\Models\Social;
use App\Services\Social\SocialService;

class GetSocialSubscribedEventsAction
{
    /**
     * Retrieve webhook subscribed events for the given social connection.
     *
     *
     * @throws DisplayableException
     *
     * @return array<string, mixed>
     */
    public function execute(Social $social): array
    {
        return SocialService::resolve($social->platform)->getSubscribedEvents($social);
    }
}
