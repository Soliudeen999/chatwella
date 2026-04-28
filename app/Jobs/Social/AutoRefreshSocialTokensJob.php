<?php

declare(strict_types=1);

namespace App\Jobs\Social;

use App\Actions\Social\RefreshSocialTokenAction;
use App\Models\Social;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Scheduled job: refresh all social tokens expiring within the next 3 days.
 *
 * Add to console.php scheduler:
 *   Schedule::job(AutoRefreshSocialTokensJob::class)->daily();
 */
class AutoRefreshSocialTokensJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        protected int $withinDays = 3,
    ) {}

    public function handle(RefreshSocialTokenAction $refreshAction): void
    {
        $socials = Social::query()
            ->healthy()
            ->expiringWithin($this->withinDays)
            ->whereNull('parent_id') // only refresh account-level tokens; pages cascade
            ->get();

        foreach ($socials as $social) {
            try {
                $success = $refreshAction->execute($social);

                if (! $success) {
                    Log::warning('AutoRefreshSocialTokensJob: refresh failed', [
                        'social_id' => $social->id,
                        'platform' => $social->platform->value,
                        'connected_by' => $social->connected_by,
                    ]);
                }
            } catch (Throwable $e) {
                Log::error('AutoRefreshSocialTokensJob: exception during refresh', [
                    'social_id' => $social->id,
                    'platform' => $social->platform->value,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
