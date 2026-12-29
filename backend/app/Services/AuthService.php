<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\TokenPair;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function __construct(
        private OtpService $otpService,
        private TokenService $tokenService,
        private CartService $cartService,
    ) {}

    /**
     * Create an unverified account and email its code. Does not log in.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        $user = User::query()->create($data)->refresh();

        $this->otpService->send($user->email, OtpPurpose::VerifyEmail);

        return $user;
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     *
     * @throws BusinessException
     */
    public function login(array $credentials, ?string $previousRefreshToken = null, ?string $cartToken = null): TokenPair
    {
        $guard = Auth::guard('web');

        if (! $guard->validate($credentials)) {
            throw new BusinessException('UNAUTHENTICATED', 'Email hoặc mật khẩu không đúng.', 401);
        }

        /** @var User $user */
        $user = $guard->getLastAttempted();

        $this->ensureNotLocked($user);

        if ($user->email_verified_at === null) {
            $this->otpService->send($user->email, OtpPurpose::VerifyEmail);

            throw new BusinessException('EMAIL_NOT_VERIFIED', 'Vui lòng xác minh email trước khi đăng nhập.', 403);
        }

        return $this->startLogin($user, $previousRefreshToken, $cartToken);
    }

    /**
     * @throws BusinessException
     */
    public function verifyEmail(string $email, string $code, ?string $previousRefreshToken = null, ?string $cartToken = null): TokenPair
    {
        $this->otpService->verify($email, OtpPurpose::VerifyEmail, $code);

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            throw new BusinessException('OTP_INVALID', 'Mã xác minh không đúng.');
        }

        $this->ensureNotLocked($user);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $this->startLogin($user, $previousRefreshToken, $cartToken);
    }

    /**
     * Always behaves the same from the outside, whether or not the account exists.
     */
    public function resendVerification(string $email): void
    {
        $needsCode = User::query()->where('email', $email)->whereNull('email_verified_at')->exists();

        $this->otpService->send($email, OtpPurpose::VerifyEmail, deliver: $needsCode);
    }

    /**
     * End this device's login, identified by the access token and/or the refresh cookie.
     */
    public function logout(User $user, ?string $refreshToken): void
    {
        $accessToken = $user->currentAccessToken();

        if ($accessToken instanceof PersonalAccessToken) {
            $this->tokenService->revokeFamily($user->id, $accessToken->name);
        }

        $this->tokenService->revokeByRefreshToken($refreshToken);
    }

    private function ensureNotLocked(User $user): void
    {
        if ($user->status === UserStatus::Locked) {
            throw new BusinessException('ACCOUNT_LOCKED', 'Tài khoản của bạn đã bị khóa.', 403);
        }
    }

    private function startLogin(User $user, ?string $previousRefreshToken, ?string $cartToken): TokenPair
    {
        $this->cartService->mergeGuestCart($user, $cartToken);

        // Signing in again on the same browser replaces the old login.
        $this->tokenService->revokeByRefreshToken($previousRefreshToken);

        return $this->tokenService->issue($user);
    }
}
