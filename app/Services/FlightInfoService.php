<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class FlightInfoService
{
    /** @var array<string, array> */
    private array $flightInfoCache = [];
    private const MAX_CACHED_FLIGHT_INFOS = 512;

    public function __construct(
        private readonly FlightAirportService $flightAirportService,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly FlightsService $flightsService,
        private readonly SiteContextService $siteContextService,
    ) {}

    public function flightInfo(array $offer, string $date): array
    {
        $cacheKey = hash('sha256', serialize([
            $offer['id'] ?? null,
            $offer['city_from'] ?? null,
            $offer['city_to'] ?? null,
            $offer['description'] ?? null,
            $offer['aircraft_label'] ?? null,
            $offer['flight_details'] ?? null,
            $date,
        ]));
        if (isset($this->flightInfoCache[$cacheKey])) {
            return $this->flightInfoCache[$cacheKey];
        }

        $stored = json_decode((string) ($offer['flight_details'] ?? ''), true);
        $custom = is_array($stored) ? $stored : [];
        $code = $custom['airline'] ?? array_key_first($this->flightsService->flightAirlines()) ?? 'SV';
        $airline = $this->flightsService->flightAirlines()[$code] ?? ['name' => $custom['airline_name'] ??
            $code, 'color' => '#009bb0'];
        $from = $custom['from_airport'] ?? $this->flightAirportService->flightAirport((string) $offer['city_from']);
        $to = $custom['to_airport'] ?? $this->flightAirportService->flightAirport((string) $offer['city_to']);
        $stops = (int) ($custom['stops'] ?? (str_contains($offer['description'], 'مع توقف') ? 1 : 0));
        $long = in_array($to[0], ['LHR', 'CDG', 'FCO', 'BKK', 'KUL'], true);
        $duration = (int) ($custom['duration_minutes'] ?? ($long ? 390 : 130));
        $layover = (int) ($custom['layover_minutes'] ?? ($stops ? 120 : 0));
        $duration += $layover;
        $departure = $custom['departure'] ?? ['08:35', '06:25', '09:00', '10:15', '12:40', '22:10'][((int)
            $offer['id'] - 1) % 6];
        $day = $this->siteContextService->validDate($date) ? $date : date('Y-m-d');
        $start = new \DateTimeImmutable($day.' '.$departure, new \DateTimeZone($from[2]));
        $end = $start->setTimezone(new \DateTimeZone('UTC'))->modify('+'.$duration.' minutes')->setTimezone(new \DateTimeZone($to[2]));
        $segments = [];
        if (! empty($custom['segments']) && is_array($custom['segments'])) {
            $segments = $this->flightConnectionsService->flightSegmentTimeline($custom['segments'], $start);
            $stops = count($segments) - 1;
            $layover = array_sum(array_column($segments, 'layover_minutes'));
            $duration = array_sum(array_column($segments, 'duration_minutes')) + $layover;
            $end = new \DateTimeImmutable($segments[count($segments) - 1]['arrival']);
            $from = $segments[0]['from'];
            $to = $segments[count($segments) - 1]['to'];
            $code = $segments[0]['airline'];
            $airline = $this->flightsService->flightAirlines()[$code] ?? [
                'name' => $segments[0]['airline_name'],
                'color' => $segments[0]['color'],
            ];
        }

        $firstSegment = $segments[0] ?? [];
        $lastSegment = $segments ? $segments[count($segments) - 1] : [];
        $info = [
            'airline' => $code,
            'airline_name_en' => ($custom['airline_name'] ?? $airline['name']) === $airline['name']
                ? ($airline['name_en'] ?? null) : null,
            'airline_name' => $custom['airline_name'] ?? $airline['name'],
            'color' => $airline['color'],
            'logo' => $custom['logo_url'] ?? $airline['logo_url'] ??
                'https://www.gstatic.com/flights/airline_logos/70px/'
                .rawurlencode($code)
                .'.png',
            'segments' => $segments,
            'airline_codes' => $segments ? array_values(array_unique(array_column($segments, 'airline'))) :
                [$code],
            'from' => $from,
            'to' => $to,
            'departure' => $start,
            'arrival' => $end,
            'duration' => $duration,
            'stops' => $stops,
            'layover' => $layover,
            'stop_airport' => $segments ? implode(
                ' → ',
                array_column(array_slice(array_column($segments, 'to'), 0, -1), 0)
            ) : $custom['stop_airport'] ?? 'RUH',
            'flight_number' => $custom['flight_number'] ?? $code.(200 + (int) $offer['id']),
            'from_terminal_name' => trim((string) ($custom['from_terminal_name'] ??
                $firstSegment['from_terminal_name'] ?? '')),
            'from_terminal_number' => trim((string) ($custom['from_terminal_number'] ??
                $firstSegment['from_terminal_number'] ?? '')),
            'to_terminal_name' => trim((string) ($custom['to_terminal_name'] ??
                $lastSegment['to_terminal_name'] ?? '')),
            'to_terminal_number' => trim((string) ($custom['to_terminal_number'] ??
                $lastSegment['to_terminal_number'] ?? '')),
            'cabin' => 'الدرجة السياحية',
            'aircraft' => $offer['aircraft_label'] ?? 'طائرة تجريبية',
        ];

        if (count($this->flightInfoCache) >= self::MAX_CACHED_FLIGHT_INFOS) {
            $this->flightInfoCache = [];
        }

        return $this->flightInfoCache[$cacheKey] = $info;
    }
}
