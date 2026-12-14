<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status === 'locked') {
            return ApiResponse::error('ACCOUNT_LOCKED', 'Tài khoản của bạn đã bị khóa.', 403);
        }

        return $next($request);
    }
}
