<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastActiveAt
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->last_active_at === null || $user->last_active_at->lte(now()->subMinutes(5)))) {
            $user->forceFill([
                'last_active_at' => now(),
            ])->saveQuietly();
        }

        return $next($request);
    }
}
