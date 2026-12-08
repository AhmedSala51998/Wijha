<?php

namespace App\Data\Integrations\Hotels;

final readonly class SupplierHotelOffer
{
    public function __construct(
        public string $provider,
        public string $providerOfferId,
        public string $providerPropertyId,
        public string $providerRoomId,
        public string $currency,
        public string $totalAmount,
        public string $expiresAt,
        public array $property,
        public array $room,
        public array $policies = [],
        public array $rawMetadata = [],
    ) {}
}
