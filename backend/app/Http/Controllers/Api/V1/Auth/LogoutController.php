<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Support\ApiResponse;
use App\Support\RefreshCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __invoke(Request $request, AuthService $authService): JsonResponse
    {
        $authService->logout($request->user(), RefreshCookie::read($request));

        return ApiResponse::ok(message: 'Đã đăng xuất.')->withCookie(RefreshCookie::forget());
    }
}
