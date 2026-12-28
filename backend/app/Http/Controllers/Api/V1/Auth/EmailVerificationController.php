<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class EmailVerificationController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function verify(VerifyEmailRequest $request): JsonResponse
    {
        $user = $this->authService->verifyEmail(
            $request->validated('email'),
            $request->validated('otp'),
            $request->session(),
        );

        return ApiResponse::ok(new UserResource($user), 'Xác minh email thành công.');
    }

    public function resend(ResendOtpRequest $request): JsonResponse
    {
        $this->authService->resendVerification($request->validated('email'));

        return ApiResponse::ok(message: 'Nếu email cần xác minh, mã mới sẽ được gửi đến hộp thư của bạn.');
    }
}
