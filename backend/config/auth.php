<?php

use App\Models\User;

return [
    'defaults' => ['guard' => 'token', 'passwords' => 'users'],

    // The "access-token" driver is registered in AppServiceProvider.
    'guards' => [
        'token' => ['driver' => 'access-token', 'provider' => 'users'],
    ],

    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => User::class],
    ],

    'passwords' => [],
];
