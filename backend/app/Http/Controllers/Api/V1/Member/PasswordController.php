<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\ChangePasswordRequest;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use App\Support\AuthResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function __construct(private ProfileService $profileService) {}

    public function sendOtp(Request $request): JsonResponse
    {
        $this->profileService->sendPasswordOtp($request->user());

        return ApiResponse::ok(message: 'Mã xác minh đã được gửi đến email của bạn.');
    }

    public function update(ChangePasswordRequest $request): JsonResponse
    {
        $tokens = $this->profileService->changePassword(
            $request->user(),
            $request->validated('otp'),
            $request->validated('password'),
        );

        return AuthResponse::tokens($tokens, 'Đổi mật khẩu thành công.');
    }
}
