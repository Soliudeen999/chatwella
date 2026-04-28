<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class EnsureUserHasBusinessContext
{
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        if (! $request->user()) {
            return $next($request);
        }

        if (current_business('id') !== null) {
            return $next($request);
        }

        return Response::error(
            message: 'Please create a Business of your own...',
            http_code: Response::HTTP_FORBIDDEN,
        );
    }
}
