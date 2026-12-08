<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ThrottleGlobalRequests extends ThrottleRequests
{
    private const REQUEST_ATTRIBUTE = 'throttled_global';

    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = ''): Response
    {
        // API routes also apply the `web` middleware group for session auth; avoid double-counting one request.
        if ($request->attributes->get(self::REQUEST_ATTRIBUTE)) {
            return $next($request);
        }

        $request->attributes->set(self::REQUEST_ATTRIBUTE, true);

        return parent::handle($request, $next, 'global');
    }
}
