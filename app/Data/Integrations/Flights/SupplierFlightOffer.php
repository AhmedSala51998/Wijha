<?php

namespace App\Data\Integrations\Flights;

final readonly class SupplierFlightOffer
{
    public function __construct(
        public string $provider,
        public string $providerOfferId,
        public string $currency,
        public string $totalAmount,
        public string $expiresAt,
        public array $itineraries,
        public array $fareRules = [],
        public array $rawMetadata = [],
    ) {}
}
