<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class PrimeFlightSearchDatesService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightsService $flightsService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly Request $request,
    ) {}

    // Search-only request cache. Booking and admin requests still read current database values.
    public function primeFlightSearchDates(array $offers, ?string $from = null, ?string $to = null): void
    {
        if (! $this->siteSettingsService->adminSchemaReady() || ! $offers) {
            return;
        }
        $ids = array_values(array_unique(array_map(fn ($offer) => (int) $offer['id'], $offers)));
        $flightSearchDatesValues = array_fill_keys($ids, []);
        $datesQuery = $this->connection->table('flight_dates')->whereIn('offer_id', $ids);
        if ($from !== null) {
            $datesQuery->where('travel_date', '>=', $from);
        }
        if ($to !== null) {
            $datesQuery->where('travel_date', '<=', $to);
        }
        foreach ($datesQuery->select('offer_id', 'travel_date', 'price', 'capacity', 'closed')->cursor() as $row) {
            $override = [];
            if ($row->price !== null) {
                $override['price'] = $row->price;
            }
            if ($row->capacity !== null) {
                $override['capacity'] = $row->capacity;
            }
            if ((int) $row->closed === 1) {
                $override['closed'] = 1;
            }
            if ($override) {
                $flightSearchDatesValues[(int) $row->offer_id][(string) $row->travel_date] = $override;
            }
        }
        $this->request->attributes->set('flight_search_dates', $flightSearchDatesValues);
        $flightSearchFareExtrasValues = [];
        $day = date('Y-m-d');
        foreach ($offers as $offer) {
            $base = $this->travelBookingService->demoFlightPrice($offer, $day);
            $all = $bags = [];
            foreach ($this->flightsService->flightFares($offer, $day) as $fare) {
                $extra = $fare['price'] - $base;
                $all[] = $extra;
                if ($fare['checked_bag'] > 0) {
                    $bags[] = $extra;
                }
            }
            $flightSearchFareExtrasValues[(int) $offer['id']] = [
                'all' => $all ? min($all) : null,
                'bags' => $bags ? min($bags) : null,
            ];
        }
        $this->request->attributes->set('flight_search_fare_extras', $flightSearchFareExtrasValues);
    }
}
