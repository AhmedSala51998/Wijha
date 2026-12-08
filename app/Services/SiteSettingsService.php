<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

#[Scoped]
final class SiteSettingsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
    ) {}

    // Legacy installations continue to run until the explicit migration is imported.
    public function adminSchemaReady(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $this->connection->table('site_content')
                ->select('content_key')
                ->limit(0)
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            return $ready = true;
        } catch (QueryException $e) {
            if ($e->getCode() === '42S02') {
                return $ready = false;
            }
            throw $e;
        }
    }

    public function flightDateSettings(int $id, string $date): ?array
    {
        if ((($this->request->attributes->get('flight_search_dates') ?? null) !== null)
            && array_key_exists($id, $this->request->attributes->get('flight_search_dates'))) {
            return $this->request->attributes->get('flight_search_dates')[$id][$date] ?? null;
        }
        if (! $this->adminSchemaReady()) {
            return null;
        }

        $q = $this->connection->table('flight_dates')
            ->where('offer_id', $id)
            ->where('travel_date', $date)
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return $q->first(null, false) ?: null;
    }

    // Current request only: avoid a separate occupancy query for every search card.
    public function primeFlightSearchSeats(array $offers, string $date): void
    {
        if (! $offers || ! $this->siteContextService->validDate($date)) {
            return;
        }
        $ids = array_values(array_unique(array_map(fn ($offer) => (int) $offer['id'], $offers)));
        $reserved = array_fill_keys($ids, 0);
        $q = $this->connection->table('booking_flight_legs as l')
            ->join('bookings as b', 'b.id', '=', 'l.booking_id')
            ->selectRaw('l.offer_id, SUM(l.seat_count) AS reserved')
            ->where('l.travel_date', $date)
            ->whereIn('l.offer_id', $ids)
            ->whereRaw("(b.status IN ('paid','paid_demo','company_credit') OR (b.status='pending_payment' AND "
                    .'(b.hold_expires_at IS NULL OR b.hold_expires_at>NOW())))')
            ->groupBy('l.offer_id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        foreach ($q as $row) {
            $reserved[(int) $row['offer_id']] = (int) $row['reserved'];
        }
        $flightSearchSeatsValues = $this->request->attributes->get('flight_search_seats', []);
        $flightSearchSeatsValues[$date] = $reserved;
        $this->request->attributes->set('flight_search_seats', $flightSearchSeatsValues);
    }

    public function siteContent(): array
    {
        static $data = null;
        if ($data !== null) {
            return $data;
        }
        $data = [];
        if ($this->adminSchemaReady()) {
            foreach ($this->connection->table('site_content')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $row) {
                $data[$row['content_key']] = $row['content_value'];
            }
        }

        return $data;
    }
}
