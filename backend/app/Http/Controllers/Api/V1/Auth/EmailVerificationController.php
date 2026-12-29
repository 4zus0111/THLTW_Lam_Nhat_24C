<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Services\AuthService;
use App\Support\ApiResponse;
use App\Support\AuthResponse;
use App\Support\CartCookie;
use App\Support\RefreshCookie;
use Illuminate\Http\JsonResponse;

class EmailVerificationController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function verify(VerifyEmailRequest $request): JsonResponse
    {
        $tokens = $this->authService->verifyEmail(
            $request->validated('email'),
            $request->validated('otp'),
            RefreshCookie::read($request),
            CartCookie::read($request),
        );

        return CartCookie::forgetAfterMerge($request, AuthResponse::tokens($tokens, 'Xác minh email thành công.'));
    }

    public function resend(ResendOtpRequest $request): JsonResponse
    {
        $this->authService->resendVerification($request->validated('email'));

        return ApiResponse::ok(message: 'Nếu email cần xác minh, mã mới sẽ được gửi đến hộp thư của bạn.');
    }
}
