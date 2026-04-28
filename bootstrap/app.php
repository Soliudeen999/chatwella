<?php

declare(strict_types=1);

use App\Exceptions\DisplayableException;
use App\Http\Middleware\EnforceJsonResponse;
use App\Http\Middleware\EnsureUserHasBusinessContext;
use App\Http\Middleware\EnsureUserIsNotSuspended;
use App\Http\Middleware\UpdateLastActiveAt;
use App\Utils\Exceptions\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\ResponseCache\Middlewares\CacheResponse;
use Spatie\ResponseCache\Middlewares\DoNotCacheResponse;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/general.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::prefix('api/v1')->middleware([
                'api',
            ])->group(function (): void {
                Route::middleware([])->as('app.v1.')->group([
                    base_path('routes/v1/api.php'),
                ]);
            });
        },
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        [
            'prefix' => 'api',
            'middleware' => ['api', 'auth:sanctum', 'ensureUserIsNotSuspended'],
        ],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([
            EnforceJsonResponse::class,
        ]);

        $middleware->alias([
            'ensureUserIsNotSuspended' => EnsureUserIsNotSuspended::class,
            'ensureUserHasBusinessContext' => EnsureUserHasBusinessContext::class,
            'updateLastActiveAt' => UpdateLastActiveAt::class,
            'doNotCacheResponse' => DoNotCacheResponse::class,
            'cacheResponse' => CacheResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // List of Exceptions that should not be logged..
        $exceptions->dontReport([
            DisplayableException::class,
        ]);

        // TODO: Uncomment this to log on sentry
        // Integration::handles($exceptions);

        $exceptions->renderable(function (Throwable $e, Request $r) {

            $response = (new ExceptionHandler)->report($e);

            if ($response) {
                return $response;
            }

            if (app()->environment('production')) {
                return response()->json(['message' => 'An error occurred, please try again later.'], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        });
    })->create();
