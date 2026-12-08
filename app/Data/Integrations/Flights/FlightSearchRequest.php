<?php

namespace App\Data\Integrations\Flights;

final readonly class FlightSearchRequest
{
    public function __construct(
        public string $origin,
        public string $destination,
        public string $departureDate,
        public ?string $returnDate,
        public int $adults,
        public int $children,
        public int $infants,
        public string $cabin,
        public string $currency,
        public array $options = [],
    ) {}
}
