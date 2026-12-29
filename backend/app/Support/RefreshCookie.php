<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class RefreshCookie
{
    public static function make(string $token): Cookie
    {
        return self::cookie($token, config('auth_tokens.refresh_ttl_days') * 24 * 60);
    }

    public static function forget(): Cookie
    {
        // A negative lifetime tells the browser to delete the cookie.
        return self::cookie('', -2628000);
    }

    public static function read(Request $request): ?string
    {
        $value = $request->cookie(config('auth_tokens.refresh_cookie.name'));

        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function cookie(string $value, int $minutes): Cookie
    {
        return cookie(
            name: config('auth_tokens.refresh_cookie.name'),
            value: $value,
            minutes: $minutes,
            path: config('auth_tokens.refresh_cookie.path'),
            secure: config('auth_tokens.refresh_cookie.secure'),
            httpOnly: true,
            sameSite: 'lax',
        );
    }
}
