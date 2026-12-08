<?php

namespace App\Data\Integrations\Flights;

final readonly class SupplierBooking
{
    public function __construct(
        public string $provider,
        public string $providerBookingReference,
        public string $status,
        public array $ticketNumbers = [],
        public array $metadata = [],
    ) {}
}
