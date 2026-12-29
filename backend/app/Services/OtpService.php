<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\BusinessException;
use App\Mail\OtpMail;
use App\Models\EmailOtp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    /**
     * Issue a new code if the per-email limits allow it. Silently does nothing otherwise,
     * so callers cannot reveal whether an account exists.
     *
     * @return bool Whether a new code was issued.
     */
    public function send(string $email, OtpPurpose $purpose, bool $deliver = true): bool
    {
        $code = DB::transaction(function () use ($email, $purpose): ?string {
            $keys = ['email' => $email, 'purpose' => $purpose];
            EmailOtp::query()->createOrFirst($keys, ['code_hash' => '']);
            $otp = EmailOtp::query()->where($keys)->lockForUpdate()->firstOrFail();

            if ($otp->last_sent_at?->gt(now()->subSeconds(config('otp.resend_cooldown_seconds')))) {
                return null;
            }

            if (! $otp->send_window_started_at?->gt(now()->subHour())) {
                $otp->send_window_started_at = now();
                $otp->send_count = 0;
            }

            if ($otp->send_count >= config('otp.max_sends_per_hour')) {
                return null;
            }

            $length = config('otp.length');
            $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

            $otp->fill([
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(config('otp.ttl_minutes')),
                'attempts' => 0,
                'last_sent_at' => now(),
                'send_count' => $otp->send_count + 1,
                'consumed_at' => null,
            ])->save();

            return $code;
        });

        if ($code !== null && $deliver) {
            Mail::to($email)->queue(new OtpMail($code, config('otp.ttl_minutes'), $purpose));
        }

        return $code !== null;
    }

    /**
     * Consume a code. The error is thrown after the transaction so failed attempts stay counted.
     *
     * @throws BusinessException
     */
    public function verify(string $email, OtpPurpose $purpose, string $code): void
    {
        $error = DB::transaction(function () use ($email, $purpose, $code): ?string {
            $otp = EmailOtp::query()
                ->where(['email' => $email, 'purpose' => $purpose])
                ->lockForUpdate()
                ->first();

            if ($otp === null || $otp->consumed_at !== null) {
                return 'OTP_INVALID';
            }

            if ($otp->attempts >= config('otp.max_attempts')) {
                return 'OTP_TOO_MANY_ATTEMPTS';
            }

            if (! $otp->expires_at?->isFuture()) {
                return 'OTP_EXPIRED';
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('attempts');

                return $otp->attempts >= config('otp.max_attempts') ? 'OTP_TOO_MANY_ATTEMPTS' : 'OTP_INVALID';
            }

            $otp->update(['consumed_at' => now()]);

            return null;
        });

        match ($error) {
            'OTP_INVALID' => throw new BusinessException($error, 'Mã xác minh không đúng.'),
            'OTP_EXPIRED' => throw new BusinessException($error, 'Mã xác minh đã hết hạn.'),
            'OTP_TOO_MANY_ATTEMPTS' => throw new BusinessException($error, 'Bạn đã nhập sai quá nhiều lần. Vui lòng yêu cầu mã mới.', 429),
            default => null,
        };
    }
}
