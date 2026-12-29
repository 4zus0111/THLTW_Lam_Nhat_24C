<?php

return [

    'access_ttl_minutes' => (int) env('ACCESS_TOKEN_TTL_MINUTES', 15),

    'refresh_ttl_days' => (int) env('REFRESH_TOKEN_TTL_DAYS', 30),

    'refresh_cookie' => [
        'name' => 'techstore_refresh',
        // Only the auth endpoints ever receive the refresh token.
        'path' => '/api/v1/auth',
        'secure' => (bool) env('REFRESH_COOKIE_SECURE', env('APP_ENV') === 'production'),
    ],

];
