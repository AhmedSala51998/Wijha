<?php

namespace App\Data\Integrations\Hotels;

final readonly class HotelSearchRequest
{
    public function __construct(
        public string $destination,
        public string $checkIn,
        public string $checkOut,
        public int $rooms,
        public int $adults,
        public array $childAges,
        public string $currency,
        public array $options = [],
    ) {}
}
