<?php

namespace App\Http\Resources;

use App\Support\TokenPair;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The refresh token is deliberately absent: it only travels in an HttpOnly cookie.
 *
 * @mixin TokenPair
 */
class AuthTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user' => new UserResource($this->user),
            'access_token' => $this->accessToken,
            'token_type' => 'Bearer',
            'expires_in' => config('auth_tokens.access_ttl_minutes') * 60,
        ];
    }
}
