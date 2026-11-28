<?php

return [
    // mock = nokol bKash page (test), sandbox = bKash sandbox, live = real
    'mode' => env('BKASH_MODE', 'mock'),

    'base' => [
        'sandbox' => 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized',
        'live' => 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized',
    ],

    'username' => env('BKASH_USERNAME'),
    'password' => env('BKASH_PASSWORD'),
    'app_key' => env('BKASH_APP_KEY'),
    'app_secret' => env('BKASH_APP_SECRET'),
];
