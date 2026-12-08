<?php

$security = strtolower(env('SMTP_SECURITY') ?: 'tls');

return [
    'default' => 'smtp',
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => $security === 'ssl' ? 'smtps' : 'smtp',
            'security' => $security,
            'require_tls' => true,
            'host' => env('SMTP_HOST'),
            'port' => (int) (env('SMTP_PORT') ?: 587),
            'username' => env('SMTP_USER'),
            'password' => env('SMTP_PASSWORD'),
            'local_domain' => 'wijha.local',
            'timeout' => 12,
        ],
    ],
    'from' => [
        'address' => env('SMTP_FROM'),
        'name' => 'Wijha',
    ],
];
