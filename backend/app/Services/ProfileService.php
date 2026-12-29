<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileService
{
    public function __construct(private OtpService $otpService) {}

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
     * Set the new password and sign out every other session of this user.
     *
     * @throws BusinessException
     */
    public function changePassword(User $user, string $code, string $password, Session $session): void
    {
        $this->otpService->verify($user->email, OtpPurpose::ChangePassword, $code);

        $session->regenerate(destroy: true);

        DB::transaction(function () use ($user, $password, $session): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $session->getId())
                ->delete();
        });
    }
}
