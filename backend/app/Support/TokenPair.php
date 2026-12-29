<?php

namespace App\Support;

use App\Models\User;

/**
 * The plain-text tokens of one login. They exist only in memory; the database stores hashes.
 */
final readonly class TokenPair
{
    public function __construct(
        public User $user,
        public string $accessToken,
        public string $refreshToken,
    ) {}
}
