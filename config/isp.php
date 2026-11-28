<?php

return [
    'name' => env('ISP_NAME', 'Tech City Communications'),
    'line1' => 'Tech City',
    'line2' => 'Communications',
    'gateway_fee_percent' => (float) env('GATEWAY_FEE_PERCENT', 0),
    'radius_ip' => env('ISP_RADIUS_IP', ''),
    'backup_keep' => (int) env('BACKUP_KEEP', 14),
    'pay' => [
        'bkash' => env('ISP_BKASH_NUMBER'),
        'nagad' => env('ISP_NAGAD_NUMBER'),
        'rocket' => env('ISP_ROCKET_NUMBER'),
        'bank' => env('ISP_BANK_INFO'),
    ],
];
