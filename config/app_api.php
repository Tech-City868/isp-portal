<?php

return [
    'default_password' => env('APP_DEFAULT_PASSWORD', 'TechCity123'),
    'min_version_code' => (int) env('APP_MIN_VERSION_CODE', 1),
    'latest_version_code' => (int) env('APP_LATEST_VERSION_CODE', 1),
    'latest_version_name' => env('APP_LATEST_VERSION_NAME', '1.0.0'),
    'update_url' => env('APP_UPDATE_URL', ''),
    'maintenance' => (bool) env('APP_API_MAINTENANCE', false),
    'maintenance_message' => env('APP_API_MAINTENANCE_MESSAGE', 'System maintenance cholche, kichukkhon pore try koro.'),
    'support_phone' => env('APP_SUPPORT_PHONE', ''),
    'support_whatsapp' => env('APP_SUPPORT_WHATSAPP', ''),
];
