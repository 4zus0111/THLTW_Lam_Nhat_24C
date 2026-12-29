<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class CartCookie
{
    public static function make(string $token): Cookie
    {
        return self::cookie($token, config('cart.guest_ttl_days') * 24 * 60);
    }

    public static function read(Request $request): ?string
    {
        $value = $request->cookie(config('cart.cookie.name'));

        return is_string($value) && Str::isUuid($value) ? $value : null;
    }

    /**
     * Drop the cookie once the guest cart it points to has been merged into a member cart.
     */
    public static function forgetAfterMerge(Request $request, JsonResponse $response): JsonResponse
    {
        // A negative lifetime tells the browser to delete the cookie.
        return self::read($request) === null
            ? $response
            : $response->withCookie(self::cookie('', -2628000));
    }

    private static function cookie(string $value, int $minutes): Cookie
    {
        return cookie(
            name: config('cart.cookie.name'),
            value: $value,
            minutes: $minutes,
            path: config('cart.cookie.path'),
            secure: config('cart.cookie.secure'),
            httpOnly: true,
            sameSite: 'lax',
        );
    }
}
