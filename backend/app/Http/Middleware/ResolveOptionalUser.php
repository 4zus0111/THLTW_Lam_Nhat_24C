<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * For endpoints open to guests and members. A bad or expired Bearer token is
 * rejected instead of silently treating the request as a guest.
 */
class ResolveOptionalUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken() !== null) {
            if (Auth::guard('sanctum')->user() === null) {
                throw new AuthenticationException;
            }

            Auth::shouldUse('sanctum');
        }

        return $next($request);
    }
}
