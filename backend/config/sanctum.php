<?php

return [

    // Bearer tokens only: no SPA session authentication and no /sanctum/csrf-cookie route.
    'stateful' => [],

    'guard' => [],

    'routes' => false,

    // Each access token carries its own "expires_at" (config/auth_tokens.php).
    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

];
