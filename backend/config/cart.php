<?php

return [

    'max_quantity_per_item' => 20,

    // Guest carts untouched for this long are pruned; the cookie lives as long.
    'guest_ttl_days' => 30,

    'cookie' => [
        'name' => 'cart_token',
        'path' => '/api/v1',
        'secure' => (bool) env('REFRESH_COOKIE_SECURE', env('APP_ENV') === 'production'),
    ],

];
