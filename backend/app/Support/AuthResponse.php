<?php

namespace App\Support;

use App\Http\Resources\AuthTokenResource;
use Illuminate\Http\JsonResponse;

class AuthResponse
{
    /**
     * Access token in the body, refresh token in the cookie.
     */
    public static function tokens(TokenPair $tokens, ?string $message = null): JsonResponse
    {
        return ApiResponse::ok(new AuthTokenResource($tokens), $message)
            ->withCookie(RefreshCookie::make($tokens->refreshToken));
    }
}
