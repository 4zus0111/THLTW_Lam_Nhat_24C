<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function __construct(private OtpService $otpService) {}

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
    public function login(array $credentials, Session $session): User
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

        return $this->startSession($user, $session);
    }

    /**
     * @throws BusinessException
     */
    public function verifyEmail(string $email, string $code, Session $session): User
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

        return $this->startSession($user, $session);
    }

    /**
     * Always behaves the same from the outside, whether or not the account exists.
     */
    public function resendVerification(string $email): void
    {
        $needsCode = User::query()->where('email', $email)->whereNull('email_verified_at')->exists();

        $this->otpService->send($email, OtpPurpose::VerifyEmail, deliver: $needsCode);
    }

    public function logout(Session $session): void
    {
        Auth::guard('web')->logout();
        $session->invalidate();
        $session->regenerateToken();
    }

    private function ensureNotLocked(User $user): void
    {
        if ($user->status === UserStatus::Locked) {
            throw new BusinessException('ACCOUNT_LOCKED', 'Tài khoản của bạn đã bị khóa.', 403);
        }
    }

    private function startSession(User $user, Session $session): User
    {
        Auth::guard('web')->login($user);
        $session->regenerate();

        return $user;
    }
}
