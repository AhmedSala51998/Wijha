<?php

namespace App\Contracts\Integrations\Flights;

use App\Data\Integrations\Flights\FlightSearchRequest;
use App\Data\Integrations\Flights\SupplierBooking;
use App\Data\Integrations\Flights\SupplierFlightOffer;

/** Search, repricing and booking operations normalized from an airline/GDS API. */
interface FlightSupplier
{
    /** @return list<SupplierFlightOffer> */
    public function search(FlightSearchRequest $request): array;

    public function reprice(string $providerOfferId): SupplierFlightOffer;

    public function book(string $providerOfferId, array $travelers, string $idempotencyKey): SupplierBooking;

    public function cancel(string $providerBookingReference): SupplierBooking;
}
