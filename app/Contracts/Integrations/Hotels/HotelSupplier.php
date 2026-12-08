<?php

namespace App\Contracts\Integrations\Hotels;

use App\Data\Integrations\Hotels\HotelSearchRequest;
use App\Data\Integrations\Hotels\SupplierHotelOffer;
use App\Data\Integrations\Hotels\SupplierHotelReservation;

/** Search, repricing and reservation operations normalized from a hotel API. */
interface HotelSupplier
{
    /** @return list<SupplierHotelOffer> */
    public function search(HotelSearchRequest $request): array;

    public function reprice(string $providerOfferId): SupplierHotelOffer;

    public function book(string $providerOfferId, array $guests, string $idempotencyKey): SupplierHotelReservation;

    public function cancel(string $providerReservationReference): SupplierHotelReservation;
}
