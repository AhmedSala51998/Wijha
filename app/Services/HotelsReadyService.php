<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

#[Scoped]
final class HotelsReadyService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    public function hotelsReady(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            // Hotel pages depend on all core hotel tables. Checking only
            // hotel_properties lets a partial migration pass and fail later while
            // loading rooms, dates, or reservations.
            $this->connection->table('hotel_properties')
                ->select('offer_id')
                ->limit(0)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $this->connection->table('hotel_rooms')
                ->select('id', 'offer_id')
                ->limit(0)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $this->connection->table('hotel_room_dates')
                ->select('room_id', 'stay_date')
                ->limit(0)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $this->connection->table('hotel_reservations')
                ->select('booking_id', 'room_id')
                ->limit(0)
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            return $ready = true;
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['42S02', '42S22'], true)) {
                return $ready = false;
            }
            throw $e;
        }
    }
}
