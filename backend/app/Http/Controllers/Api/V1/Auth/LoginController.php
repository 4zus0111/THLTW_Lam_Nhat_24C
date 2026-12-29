<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use App\Support\AuthResponse;
use App\Support\CartCookie;
use App\Support\RefreshCookie;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request, AuthService $authService): JsonResponse
    {
        $tokens = $authService->login(
            $request->validated(),
            RefreshCookie::read($request),
            CartCookie::read($request),
        );

        return CartCookie::forgetAfterMerge($request, AuthResponse::tokens($tokens, 'Đăng nhập thành công.'));
    }
}
