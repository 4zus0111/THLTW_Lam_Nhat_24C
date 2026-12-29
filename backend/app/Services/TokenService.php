<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\RefreshToken;
use App\Models\User;
use App\Support\TokenPair;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * A "family" is one login on one device: every refresh token rotated from that login,
 * plus the access tokens issued with them (their token name is the family id).
 */
class TokenService
{
    public function issue(User $user, ?string $familyId = null): TokenPair
    {
        $familyId ??= (string) Str::uuid();

        $accessToken = $user->createToken(
            $familyId,
            ['*'],
            now()->addMinutes(config('auth_tokens.access_ttl_minutes')),
        )->plainTextToken;

        $refreshToken = Str::random(64);

        $user->refreshTokens()->create([
            'family_id' => $familyId,
            'token_hash' => $this->hash($refreshToken),
            'expires_at' => now()->addDays(config('auth_tokens.refresh_ttl_days')),
        ]);

        return new TokenPair($user, $accessToken, $refreshToken);
    }

    /**
     * Exchange a refresh token for a new pair. Each refresh token works once; presenting a
     * used one means it was copied, so the whole family is revoked.
     * The error is thrown after the transaction so revocations are committed.
     *
     * @throws BusinessException
     */
    public function rotate(string $refreshToken): TokenPair
    {
        $result = DB::transaction(function () use ($refreshToken): TokenPair|string {
            $token = $this->find($refreshToken, lock: true);

            if ($token === null) {
                return 'UNAUTHENTICATED';
            }

            // Soft-deleted users resolve to null.
            $user = $token->user;

            if ($token->used_at !== null || $user === null) {
                $this->revokeFamily($token->user_id, $token->family_id);

                return 'UNAUTHENTICATED';
            }

            if (! $token->expires_at?->isFuture()) {
                return 'UNAUTHENTICATED';
            }

            if ($user->status === UserStatus::Locked) {
                $this->revokeAll($user);

                return 'ACCOUNT_LOCKED';
            }

            $token->update(['used_at' => now()]);

            return $this->issue($user, $token->family_id);
        });

        if ($result === 'ACCOUNT_LOCKED') {
            throw new BusinessException($result, 'Tài khoản của bạn đã bị khóa.', 403);
        }

        if (is_string($result)) {
            throw new BusinessException($result, 'Vui lòng đăng nhập để tiếp tục.', 401);
        }

        return $result;
    }

    /**
     * Revoke the login that owns this refresh token, if any.
     */
    public function revokeByRefreshToken(?string $refreshToken): void
    {
        $token = $refreshToken === null ? null : $this->find($refreshToken);

        if ($token !== null) {
            $this->revokeFamily($token->user_id, $token->family_id);
        }
    }

    public function revokeFamily(int $userId, string $familyId): void
    {
        RefreshToken::query()->where(['user_id' => $userId, 'family_id' => $familyId])->delete();

        PersonalAccessToken::query()
            ->where('tokenable_type', (new User)->getMorphClass())
            ->where('tokenable_id', $userId)
            ->where('name', $familyId)
            ->delete();
    }

    /**
     * Sign the user out on every device.
     */
    public function revokeAll(User $user): void
    {
        $user->refreshTokens()->delete();
        $user->tokens()->delete();
    }

    private function find(string $refreshToken, bool $lock = false): ?RefreshToken
    {
        return RefreshToken::query()
            ->where('token_hash', $this->hash($refreshToken))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
