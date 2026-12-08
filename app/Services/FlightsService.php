<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class FlightsService
{
    /** @var array<string, array<string, array>> */
    private array $flightFareCache = [];
    private const MAX_CACHED_FARE_SETS = 512;

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly DynamicDefaultsService $dynamicDefaultsService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly Factory $views,
    ) {}

    // Stored flight metadata with a safe fallback for legacy demo offers.
    public function flightAirlines(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $airlines = [];
        if ($this->siteSettingsService->adminSchemaReady()) {
            foreach ($this->connection->table('airline_catalog')
                ->where('enabled', 1)
                ->orderByRaw('name')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $row) {
                $airlines[$row['code']] = [
                    'name' => $row['name'],
                    'name_en' => $row['name_en'] ?? null,
                    'color' => $row['color'],
                    'logo_url' => $row['logo_url'],
                ];
            }
        } else {
            $airlines = $this->dynamicDefaultsService->initialAirlines();
        }

        return $cached = $airlines;
    }

    public function flightDuration(int $minutes): string
    {
        return sprintf('%02dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }

    public function flightFareKey(mixed $key): string
    {
        return is_string($key)
            && in_array($key, ['light', 'standard', 'value', 'flex'], true) ? $key : 'light';
    }

    public function flightFarePrice(array $offer, string $date, mixed $key): float
    {
        return $this->flightFares($offer, $date)[$this->flightFareKey($key)]['price'];
    }

    public function flightFares(array $offer, string $date): array
    {
        $cacheKey = hash('sha256', serialize([
            $offer['id'] ?? null,
            $offer['price'] ?? null,
            $offer['kind'] ?? null,
            $offer['flight_details'] ?? null,
            $date,
        ]));
        if (isset($this->flightFareCache[$cacheKey])) {
            return $this->flightFareCache[$cacheKey];
        }

        $base = $this->travelBookingService->demoFlightPrice($offer, $date);
        $meta = json_decode((string) ($offer['flight_details'] ?? ''), true);
        $fares = [];
        foreach ($this->pricingBaggageService->defaultFlightFares() as $row) {
            $key = $row['fare_key'];
            $fares[$key] = [
                'name' => $row['name'],
                'extra' => (float) $row['extra'],
                'price' => $base + (float) $row['extra'],
                'cabin_bag' => (int) $row['cabin_bag'],
                'checked_bag' => (int) $row['checked_bag'],
                'cancel' => $row['cancel_policy'],
                'change' => $row['change_policy'],
                'seat' => $row['seat_policy'],
                'name_en' => $row['name_en'] ?? null,
                'cancel_en' => $row['cancel_policy_en'] ?? null,
                'change_en' => $row['change_policy_en'] ?? null,
                'seat_en' => $row['seat_policy_en'] ?? null,
            ];
        }
        foreach ($meta['fares'] ?? [] as $key => $fare) {
            if (isset($fares[$key]) && is_array($fare)) {
                foreach (['name', 'cancel', 'change', 'seat'] as $field) {
                    if (isset($fare[$field]) && $fare[$field] !== $fares[$key][$field]) {
                        $fares[$key][$field.'_en'] = null;
                    }
                }
                $fares[$key] = array_merge($fares[$key], $fare);
                $fares[$key]['price'] = $base + max(0, (float) ($fare['extra'] ?? 0));
            }
        }

        if (count($this->flightFareCache) >= self::MAX_CACHED_FARE_SETS) {
            $this->flightFareCache = [];
        }

        return $this->flightFareCache[$cacheKey] = $fares;
    }

    public function flightIcon(string $kind): string
    {
        $icons = [
            'takeoff' => 'shared.flights.flight-icon.path',
            'landing' => 'shared.flights.flight-icon.path-2',
            'bag' => 'shared.flights.flight-icon.rect',
            'plane' => 'shared.flights.flight-icon.path-3',
            'clock' => 'shared.flights.flight-icon.circle',
            'seat' => 'shared.flights.flight-icon.path-4',
            'calendar' => 'shared.flights.flight-icon.rect-2',
        ];

        return $this->views->make(
            'shared.flights.flight-icon.flight-icon',
            ['iconView' => $icons[$kind] ?? $icons['clock']],
        )->render();
    }

    public function flightLogo(array $f): string
    {
        return $this->views->make('shared.flights.flight-logo.airline-logo', ['f' => $f ?? null])->render();
    }

    public function flightLuggage(bool $checked = false): string
    {
        static $counter = 0;
        $id = 'luggage-'.++$counter;
        $width = $checked ? 28 : 23;
        $left = (48 - $width) / 2;

        return $this->views->make(
            'shared.flights.flight-luggage.fare-luggage',
            [
                'id' => $id ?? null,
                'left' => $left ?? null,
                'width' => $width ?? null,
            ]
        )->render();
    }

    public function flightTime(\DateTimeImmutable $date, bool $clock24 = false): string
    {
        return $clock24 ? $date->format('H:i') : $date->format('h:i').' '
            .((int) $date->format('H') < 12 ? 'ص' : 'م');
    }
}
