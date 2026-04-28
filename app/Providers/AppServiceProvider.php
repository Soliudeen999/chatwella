<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\Business\BusinessStatus;
use App\Exceptions\InactiveBusinessException;
use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Invite;
use App\Models\Message;
use App\Models\Social;
use App\Models\Ticket;
use App\Models\User;
use App\Observers\InviteObserver;
use App\Observers\MessageObserver;
use App\Observers\SocialObserver;
use App\Observers\TicketObserver;
use App\Observers\UserObserver;
use App\Policies\ActivityPolicy;
use App\Policies\BusinessPolicy;
use App\Policies\InvitePolicy;
use App\Policies\MessagePolicy;
use App\Policies\SocialPolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Utils\Macros\GeneralMacro;
use App\Utils\Macros\ResponseMacro;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Override;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[Override]
    public function register(): void
    {
        if (
            $this->app->environment('local') &&
            class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)
        ) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }

        $this->registerCurrentBusinessSingleton();
        $this->registerCurrentBusinessUserSingleton();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Scramble::afterOpenApiGenerated(function (OpenApi $openApi) {
            $openApi->secure(
                SecurityScheme::http('bearer')
            );
        });

        (new ResponseMacro)->register();
        (new GeneralMacro)->register();

        $this->registerObservers();
        $this->registerPolicies();
        $this->registerConfigs();
        $this->registerRateLimits();
    }

    public function registerConfigs(): void
    {
        DB::prohibitDestructiveCommands($this->app->environment('production'));
        // Model::shouldBeStrict();
        Model::preventLazyLoading(! $this->app->environment('production'));
        Relation::enforceMorphMap(static::getMorphMappings());
        URL::forceHttps($this->app->environment('production'));
    }

    public function registerObservers(): void
    {
        User::observe(UserObserver::class);
        Social::observe(SocialObserver::class);
        Invite::observe(InviteObserver::class);
        Ticket::observe(TicketObserver::class);
        Message::observe(MessageObserver::class);
    }

    public function registerPolicies(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Business::class, BusinessPolicy::class);
        Gate::policy(Social::class, SocialPolicy::class);
        Gate::policy(Invite::class, InvitePolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
    }

    public static function getMorphMappings(): array
    {
        return [
            'user' => User::class,
            'invite' => Invite::class,
            'social' => Social::class,
            'ticket' => Ticket::class,
            'message' => Message::class,
        ];
    }

    public function registerRateLimits(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('authentication', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }

    private function registerCurrentBusinessSingleton(): void
    {
        if ($this->shouldSkipCurrentBusinessSingleton()) {
            return;
        }

        $this->app->scoped('Business', fn () => $this->resolveBusiness());
    }

    private function registerCurrentBusinessUserSingleton(): void
    {
        if ($this->shouldSkipCurrentBusinessSingleton()) {
            return;
        }

        $this->app->scoped('BusinessUser', fn () => $this->resolveBusinessUser());
    }

    private function shouldSkipCurrentBusinessSingleton(): bool
    {
        if (! $this->app->runningInConsole()) {
            return false;
        }

        $command = $_SERVER['argv'][1] ?? null;

        return is_string($command) && str_starts_with($command, 'scramble:');
    }

    private function resolveBusiness(): ?Business
    {
        /** @var ?int $businessId */
        $businessId = $this->app->bound('currentBusinessId')
            ? $this->app->make('currentBusinessId')
            : null;

        if ($businessId === null) {
            $user = request()->user() ?? Auth::user();

            $businessId = $user?->current_business_id;

            if ($businessId === null && $user !== null) {
                $businessId = $user->businesses()
                    ->select('businesses.id')
                    ->orderBy('business_user.id')
                    ->value('businesses.id');

                $businessId ??= $user->ownedBusinesses()
                    ->select('businesses.id')
                    ->orderBy('businesses.id')
                    ->value('businesses.id');

                if ($businessId !== null) {
                    $user->forceFill([
                        'current_business_id' => $businessId,
                    ])->saveQuietly();

                    $this->app->instance('currentBusinessId', (int) $businessId);
                }
            }
        }

        if ($businessId === null) {
            return null;
        }

        $cacheKey = "business:{$businessId}";

        /** @var array<string, mixed>|null $cachedAttributes */
        $cachedAttributes = Cache::remember(
            $cacheKey,
            now()->addMinutes(5),
            static fn (): ?array => Business::query()->find($businessId)?->getAttributes()
        );

        if ($cachedAttributes === null) {
            return null;
        }

        /** @var Business $business */
        $business = (new Business)->newFromBuilder($cachedAttributes);

        if ($business->status !== BusinessStatus::Active) {
            throw new InactiveBusinessException;
        }

        return $business;
    }

    private function resolveBusinessUser(): ?BusinessUser
    {
        $user = request()->user() ?? Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        /** @var ?Business $business */
        $business = app('Business');

        $businessId = $business?->id ?? $user->current_business_id;

        if ($businessId === null) {
            return null;
        }

        $cacheKey = "business_user:{$businessId}:{$user->id}";

        /** @var array<string, mixed>|null $cachedAttributes */
        $cachedAttributes = Cache::remember(
            $cacheKey,
            now()->addMinutes(5),
            static fn (): ?array => BusinessUser::query()
                ->where('business_id', $businessId)
                ->where('user_id', $user->id)
                ->first()?->getAttributes()
        );

        if ($cachedAttributes === null) {
            return null;
        }

        /** @var BusinessUser $businessUser */
        $businessUser = (new BusinessUser)->newFromBuilder($cachedAttributes);

        return $businessUser;
    }
}
