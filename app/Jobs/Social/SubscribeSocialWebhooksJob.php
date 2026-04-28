<?php

declare(strict_types=1);

namespace App\Jobs\Social;

use App\Actions\Social\SubscribeSocialWebhooksAction;
use App\Models\Social;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SubscribeSocialWebhooksJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $socialId,
    ) {}

    public function handle(SubscribeSocialWebhooksAction $action): void
    {
        $social = Social::query()->find($this->socialId);

        if (! $social instanceof Social) {
            return;
        }

        $action->execute($social);
    }
}
