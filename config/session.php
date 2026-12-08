<?php

return [
    'driver' => env('SESSION_DRIVER', 'file'),
    'lifetime' => 30,
    'expire_on_close' => true,
    'encrypt' => false,
    'files' => storage_path('framework/sessions'),
    'cookie' => 'PHPSESSID',
    'path' => '/',
    'domain' => null,
    'http_only' => true,
    'lottery' => [2, 100],
];
