<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

class AdminApiAuthentication
{
    public function handle($request, $next)
    {
        $guards = config('sanctum.guard');
        // An explicit bearer token must never inherit a browser session's privileges.
        $stateful = ! $request->bearerToken() && EnsureFrontendRequestsAreStateful::fromFrontend($request);
        if (! $stateful) {
            config(['sanctum.guard' => []]);
        }
        if ($request->bearerToken()) {
            Auth::forgetGuards();
        }
        try {
            return $stateful
                ? app(EnsureFrontendRequestsAreStateful::class)->handle($request, $next)
                : $next($request);
        } finally {
            config(['sanctum.guard' => $guards]);
            if ($request->bearerToken()) {
                Auth::forgetGuards();
            }
        }
    }
}
