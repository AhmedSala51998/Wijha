<?php

return [
    'publishable_key' => env('MOYASAR_PUBLISHABLE_KEY', ''),
    'secret_key' => env('MOYASAR_SECRET_KEY', ''),
    'webhook_secret' => env('MOYASAR_WEBHOOK_SECRET', ''),
    'currency' => env('MOYASAR_CURRENCY', 'SAR'),
    'enabled' => env('MOYASAR_ENABLED', false),
];
