<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Services\TokenService;
use App\Support\ApiResponse;
use App\Support\RefreshCookie;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function __construct(private TokenService $tokenService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status === UserStatus::Locked) {
            $this->tokenService->revokeAll($request->user());

            return ApiResponse::error('ACCOUNT_LOCKED', 'Tài khoản của bạn đã bị khóa.', 403)
                ->withCookie(RefreshCookie::forget());
        }

        return $next($request);
    }
}
