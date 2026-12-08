<?php

return [
    'http' => [
        'connect_timeout' => (int) env('PROVIDER_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('PROVIDER_TIMEOUT', 25),
    ],
    'payments' => [
        'driver' => env('PAYMENT_DRIVER', 'demo'),
        'adapters' => [
            'custom' => env('PAYMENT_ADAPTER'),
        ],
        'base_url' => env('PAYMENT_API_BASE_URL'),
        'api_key' => env('PAYMENT_API_KEY'),
        'api_secret' => env('PAYMENT_API_SECRET'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
    ],
    'flights' => [
        'driver' => env('FLIGHT_PROVIDER', 'demo'),
        'adapters' => [
            'custom' => env('FLIGHT_PROVIDER_ADAPTER'),
        ],
        'base_url' => env('FLIGHT_API_BASE_URL'),
        'api_key' => env('FLIGHT_API_KEY'),
        'api_secret' => env('FLIGHT_API_SECRET'),
    ],
    'hotels' => [
        'driver' => env('HOTEL_PROVIDER', 'demo'),
        'adapters' => [
            'custom' => env('HOTEL_PROVIDER_ADAPTER'),
        ],
        'base_url' => env('HOTEL_API_BASE_URL'),
        'api_key' => env('HOTEL_API_KEY'),
        'api_secret' => env('HOTEL_API_SECRET'),
    ],
];
