<?php

return [
    'tabby' => [
        'enabled' => (bool) env('TABBY_ENABLED', false),
        'base_url' => rtrim((string) env('TABBY_BASE_URL', 'https://api.tabby.sa'), '/'),
        'secret_key' => env('TABBY_SECRET_KEY', ''),
        'merchant_code' => env('TABBY_MERCHANT_CODE', ''),
        'webhook_header' => env('TABBY_WEBHOOK_HEADER', 'X-Wijha-Tabby-Webhook'),
        'webhook_secret' => env('TABBY_WEBHOOK_SECRET', ''),
    ],
    'tamara' => [
        'enabled' => (bool) env('TAMARA_ENABLED', false),
        'base_url' => rtrim((string) env('TAMARA_BASE_URL', 'https://api-sandbox.tamara.co'), '/'),
        'api_token' => env('TAMARA_API_TOKEN', ''),
        'notification_token' => env('TAMARA_NOTIFICATION_TOKEN', ''),
        // Leave blank when the merchant account uses single checkout and lets Tamara choose the plan.
        'payment_type' => env('TAMARA_PAYMENT_TYPE', ''),
        'instalments' => env('TAMARA_INSTALMENTS', ''),
        'checkout_expiry_minutes' => (int) env('TAMARA_CHECKOUT_EXPIRY_MINUTES', 30),
    ],
];
