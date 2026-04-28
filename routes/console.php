<?php

declare(strict_types=1);

use App\Jobs\Social\AutoRefreshSocialTokensJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Jobs
|--------------------------------------------------------------------------
*/

// Refresh social tokens that expire within the next 3 days — runs daily at 02:00 UTC
Schedule::job(new AutoRefreshSocialTokensJob(withinDays: 3))
    ->dailyAt('02:00')
    ->name('social-token-auto-refresh')
    ->withoutOverlapping()
    ->onOneServer();
