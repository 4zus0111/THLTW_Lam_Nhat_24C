<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\TokenPair;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function __construct(
        private OtpService $otpService,
        private TokenService $tokenService,
    ) {}

    /**
     * @param  array<string, string|null>  $data
     */
    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    /**
     * @throws BusinessException
     */
    public function sendPasswordOtp(User $user): void
    {
        if (! $this->otpService->send($user->email, OtpPurpose::ChangePassword)) {
            throw new BusinessException('TOO_MANY_REQUESTS', 'Bạn vừa yêu cầu mã. Vui lòng đợi một lúc rồi thử lại.', 429);
        }
    }

    /**
     * Set the new password, revoke every token of this user and give this device a new pair.
     *
     * @throws BusinessException
     */
    public function changePassword(User $user, string $code, string $password): TokenPair
    {
        $this->otpService->verify($user->email, OtpPurpose::ChangePassword, $code);

        return DB::transaction(function () use ($user, $password): TokenPair {
            $user->forceFill(['password' => $password])->save();
            $this->tokenService->revokeAll($user);

            return $this->tokenService->issue($user);
        });
    }
}
