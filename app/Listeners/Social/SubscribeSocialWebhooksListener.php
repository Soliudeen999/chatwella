<?php

declare(strict_types=1);

namespace App\Listeners\Social;

use App\Events\Social\SocialCreated;
use App\Jobs\Social\SubscribeSocialWebhooksJob;

class SubscribeSocialWebhooksListener
{
    public function handle(SocialCreated $event): void
    {
        SubscribeSocialWebhooksJob::dispatch($event->social->id);
    }
}
