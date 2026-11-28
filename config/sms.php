<?php

return [
    // log = shudhu portal e save hoy, SMS jay na. http = real gateway
    'driver' => env('SMS_DRIVER', 'log'),
    'balance' => env('SMS_BALANCE', 0),
    'company' => env('SMS_COMPANY', env('ISP_NAME', 'Tech City')),

    'http' => [
        'method' => env('SMS_HTTP_METHOD', 'GET'),
        'url' => env('SMS_HTTP_URL'),
        // {number} ar {message} automatic boshbe
        'query' => env('SMS_HTTP_QUERY'),
        // response e ei text thakle success dhora hobe (faka rakhle HTTP 200 hole success)
        'success' => env('SMS_HTTP_SUCCESS'),
    ],
];
