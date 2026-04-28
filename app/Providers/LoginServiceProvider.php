<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\AuthService;
use Illuminate\Support\ServiceProvider;
use Override;

class LoginServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(AuthService::class, static fn (): AuthService => new AuthService);
    }
}
