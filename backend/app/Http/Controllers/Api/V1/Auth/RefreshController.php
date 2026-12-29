<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Services\TokenService;
use App\Support\AuthResponse;
use App\Support\RefreshCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefreshController extends Controller
{
    public function __invoke(Request $request, TokenService $tokenService): JsonResponse
    {
        $refreshToken = RefreshCookie::read($request)
            ?? throw new BusinessException('UNAUTHENTICATED', 'Vui lòng đăng nhập để tiếp tục.', 401);

        return AuthResponse::tokens($tokenService->rotate($refreshToken));
    }
}
