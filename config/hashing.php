<?php

return [
    'driver' => 'bcrypt',
    'bcrypt' => [
        'rounds' => 10,
        'verify' => false,
    ],
    'rehash_on_login' => false,
];
