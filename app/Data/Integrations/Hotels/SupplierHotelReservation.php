<?php

namespace App\Data\Integrations\Hotels;

final readonly class SupplierHotelReservation
{
    public function __construct(
        public string $provider,
        public string $providerReservationReference,
        public string $status,
        public array $metadata = [],
    ) {}
}
