<?php

use App\Models\Customer;

return [
    'defaults' => ['guard' => 'customer', 'passwords' => 'customers'],
    'guards' => [
        'admin' => ['driver' => 'session', 'provider' => 'administrators'],
        'customer' => ['driver' => 'session', 'provider' => 'customers'],
    ],
    'providers' => [
        'administrators' => ['driver' => 'wijha-admin', 'model' => \App\Models\AdminStaff::class],
        'customers' => ['driver' => 'eloquent', 'model' => Customer::class],
    ],
];
