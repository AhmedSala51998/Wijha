<?php

namespace App\Repositories;

use App\Models\Passenger;

final class PassengerRepository
{
    public function __construct(private readonly Passenger $passengers) {}

    public function forDocument(int $bookingId, bool $includePassport = false): array
    {
        $columns = $includePassport ? ['full_name', 'passport_encrypted'] : ['full_name'];

        return $this->passengers->newQuery()
            ->where('booking_id', $bookingId)
            ->orderBy('id')
            ->get($columns)
            ->map(static fn (Passenger $person): array => $person->getAttributes())
            ->all();
    }
}
