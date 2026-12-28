<?php

return [
    'phone' => [
        'expiry_minutes' => 5,
        'resend_seconds' => 60,
        'max_attempts' => 5,
        'hourly_sends' => 5,
    ],
    // Android SMS Gateway Local Server: POST {url}/message using Basic Authentication.
    'sms_gateway' => [
        'enabled' => env('SMS_GATEWAY_ENABLED', false),
        'url' => env('SMS_GATEWAY_URL', ''),
        'username' => env('SMS_GATEWAY_USERNAME', ''),
        'password' => env('SMS_GATEWAY_PASSWORD', ''),
        'sim_number' => env('SMS_GATEWAY_SIM_NUMBER'),
    ],
];
