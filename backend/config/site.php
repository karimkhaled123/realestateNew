<?php

return [
    'indexable' => (bool) env('SITE_INDEXABLE', false),
    // Shown on the contact page. Blank entries appear as "to be added before launch".
    'operator' => [
        'name' => env('OPERATOR_NAME'),
        'address' => env('OPERATOR_ADDRESS'),
        'email' => env('OPERATOR_EMAIL'),
        'phone' => env('OPERATOR_PHONE'),
        'register_number' => env('OPERATOR_REGISTER_NUMBER'),
        'tax_number' => env('OPERATOR_TAX_NUMBER'),
    ],
    'show_ad_placeholders' => (bool) env('SHOW_AD_PLACEHOLDERS', false),

    // Text pages. Their words are in resources/content.
    'pages' => ['privacy', 'terms', 'contact'],

    'locales' => ['en', 'ar'],

    // Shops' opening hours are stored in this time zone.
    'timezone' => 'Asia/Beirut',

    'usd_lbp_rate' => (float) env('USD_LBP_RATE', 89500),

    'map' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        // Starting point and default place to measure from: Hamra, Beirut
        'center' => ['lat' => 33.8959, 'lng' => 35.4825],
    ],

    // index.html produced by the Angular build, relative to the backend folder.
    'shell_path' => env('APP_SHELL_PATH', 'resources/app/index.html'),

    'auth' => [
        'access_minutes' => 15,
        'idle_hours' => 12,
        'absolute_days' => 7,
        // Two tabs may refresh at the same moment. Inside this window an old
        // refresh token is refused; after it, reuse is treated as theft.
        'reuse_grace_seconds' => 20,
    ],

    // Prices checked longer ago than this are hidden from visitors until checked again.
    'max_price_age_days' => (int) env('MAX_PRICE_AGE_DAYS', 90),

    // Days a handled correction or removal request is kept before it is deleted.
    'owner_request_days' => 90,
];
