<?php

// Read by Laravel's TrustProxies middleware.
return [
    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1'),
];
