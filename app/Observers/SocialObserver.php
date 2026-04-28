<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\Social\SocialCreated;
use App\Models\Social;
use Illuminate\Support\Facades\Log;

class SocialObserver
{
    public function created(Social $social): void
    {
        Log::info('Social account connected', [
            'social_id' => $social->id,
            'platform' => $social->platform->value,
            'connected_by' => $social->connected_by,
        ]);

        // Dispatch event to trigger webhook subscription on platform
        SocialCreated::dispatch($social);
    }

    public function updated(Social $social): void
    {
        // Log when a token transitions from valid→invalid so it is easy to trace in production
        if ($social->wasChanged('token_valid') && ! $social->token_valid) {
            Log::warning('Social token invalidated', [
                'social_id' => $social->id,
                'platform' => $social->platform->value,
                'connected_by' => $social->connected_by,
            ]);
        }
    }

    public function deleted(Social $social): void
    {
        Log::info('Social account disconnected', [
            'social_id' => $social->id,
            'platform' => $social->platform->value,
            'connected_by' => $social->connected_by,
        ]);
    }

    public function restored(Social $social): void {}

    public function forceDeleted(Social $social): void {}
}
