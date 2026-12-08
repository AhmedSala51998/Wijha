<?php

return [
    'translator_url' => env('CATALOG_TRANSLATOR_URL'),
    'translator_key' => env('CATALOG_TRANSLATOR_KEY'),
    'tables' => [
        'offers' => [
            'key' => 'id',
            'fields' => [
                'title' => 'title_en',
                'description' => 'description_en',
                'city_from' => 'city_from_en',
                'city_to' => 'city_to_en',
                'aircraft_label' => 'aircraft_label_en',
            ],
        ],
        'hotel_rooms' => [
            'key' => 'id',
            'fields' => [
                'name' => 'name_en',
            ],
        ],
        'hotel_properties' => [
            'key' => 'offer_id',
            'fields' => [
                'country' => 'country_en',
                'address' => 'address_en',
                'amenities' => 'amenities_en',
                'policies' => 'policies_en',
            ],
        ],
        'accounting_accounts' => [
            'key' => 'id',
            'fields' => [
                'name_ar' => 'name_en',
            ],
        ],
        'accounting_cost_centers' => [
            'key' => 'id',
            'fields' => [
                'name_ar' => 'name_en',
            ],
        ],
        'accounting_currencies' => [
            'key' => 'currency_code',
            'fields' => [
                'name_ar' => 'name_en',
            ],
        ],
        'currency_rates' => [
            'key' => 'code',
            'fields' => [
                'label' => 'label_en',
            ],
        ],
        'default_fares' => [
            'key' => 'fare_key',
            'fields' => [
                'name' => 'name_en',
                'cancel_policy' => 'cancel_policy_en',
                'change_policy' => 'change_policy_en',
                'seat_policy' => 'seat_policy_en',
            ],
        ],
        'airline_catalog' => [
            'key' => 'code',
            'fields' => [
                'name' => 'name_en',
                'country' => 'country_en',
            ],
        ],
    ],
];
