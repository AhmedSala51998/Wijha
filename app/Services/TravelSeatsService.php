<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class TravelSeatsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Factory $views,
    ) {}

    public function bookedSeatsHtml(array $b): string
    {

        $q = $this->connection->table('booking_seats as s')
            ->join('offers as o', 'o.id', '=', 's.offer_id')
            ->selectRaw('s.*,o.title')
            ->where('booking_id', $b['id'])
            ->orderByRaw('offer_id,segment_index,passenger_index')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rows = $q->all();
        if (! $rows) {
            return '';
        }
        $viewData = [];
        $viewData['box'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        foreach ($rows as $r) {
            $viewData['r-rows1'][] = [
                'r' => $r ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
            ];
        }

        return $this->views->make('shared.travel-seats.booked-seats-html.content', ['bodySections' => $viewData
            ?? []])->render();
    }

    public function seatOptions(array $offer, string $date): array
    {
        $settings = $this->siteSettingsService->flightDateSettings((int) $offer['id'], $date);
        $capacity = (int) ($settings['capacity'] ?? $offer['seat_capacity'] ?? 0);
        $meta = json_decode($offer['flight_details'] ?? '', true) ?: [];
        $columns = str_split($meta['seat_columns'] ?? 'ABCDEF');
        $out = [];
        for ($n = 0; $n < $capacity; $n++) {
            $out[] = intdiv($n, count($columns)) + 1 .$columns[$n % count($columns)];
        }

        return $out;
    }
}
