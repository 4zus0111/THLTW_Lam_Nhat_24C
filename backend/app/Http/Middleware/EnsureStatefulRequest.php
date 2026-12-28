<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStatefulRequest
{
    /**
     * Sanctum only starts a session for requests from a stateful domain (Origin/Referer).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return ApiResponse::error('SESSION_REQUIRED', 'Yêu cầu phải được gửi từ giao diện web của cửa hàng.', 400);
        }

        return $next($request);
    }
}
