<?php

namespace App\Repositories;

use App\Models\Booking;

final class BookingRepository
{
    public function __construct(private readonly Booking $bookings) {}

    public function findWithOffer(int $id): ?array
    {
        return $this->bookings->newQuery()
            ->join('offers', 'offers.id', '=', 'bookings.offer_id')
            ->where('bookings.id', $id)
            ->first(['bookings.*', 'offers.title', 'offers.kind', 'offers.city_to'])
            ?->getAttributes();
    }

    public function findForCustomer(int $id, int $customerId): ?array
    {
        return $this->bookings->newQuery()
            ->join('offers', 'offers.id', '=', 'bookings.offer_id')
            ->leftJoin('payments', 'payments.booking_id', '=', 'bookings.id')
            ->where('bookings.id', $id)
            ->where('bookings.user_id', $customerId)
            ->first([
                'bookings.*', 'offers.title', 'offers.kind', 'offers.city_from', 'offers.city_to',
                'offers.flight_details as offer_flight_details',
                'payments.method', 'payments.card_last4',
            ])
            ?->getAttributes();
    }

    public function findForCustomerReference(string $reference, int $customerId): ?array
    {
        return $this->bookings->newQuery()
            ->join('offers', 'offers.id', '=', 'bookings.offer_id')
            ->leftJoin('payments', 'payments.booking_id', '=', 'bookings.id')
            ->where('bookings.reference_code', $reference)
            ->where('bookings.user_id', $customerId)
            ->first([
                'bookings.*', 'offers.title', 'offers.kind', 'offers.city_from', 'offers.city_to',
                'offers.flight_details as offer_flight_details',
                'payments.method', 'payments.card_last4',
            ])
            ?->getAttributes();
    }
}
