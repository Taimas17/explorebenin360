<?php

return [
    'commission_percent' => env('COMMISSION_PERCENT', 12),
    'paystack' => [
        'test_mode' => env('PAYSTACK_TEST_MODE', true),
        'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
        'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'callback_url' => env('PAYSTACK_CALLBACK_URL', env('FRONTEND_URL', 'http://localhost:5175') . '/checkout/callback'),
    ],
];
