<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;

#[Scoped]
final class FlightConnectionsService
{
    public function __construct(
        private readonly FlightAirportService $flightAirportService,
        private readonly FlightsService $flightsService,
        private readonly SiteContextService $siteContextService,
        private readonly Factory $views,
    ) {}

    public function adminFlightSegments(array $meta, array $post): array
    {
        $stops = (int) $meta['stops'];
        $airports = [
            $meta['from_airport'] ?? $this->flightAirportService->flightAirport((string) $post['city_from']),
        ];
        for ($i = 0; $i < $stops; $i++) {
            $code = strtoupper(trim((string) ($post['connection_code'][$i] ?? '')));
            $name = trim((string) ($post['connection_name'][$i] ?? ''));
            $zone = (string) ($post['connection_zone'][$i] ?? '');
            $wait = filter_var($post['connection_wait'][$i] ?? null, FILTER_VALIDATE_INT);
            if (! preg_match('/^[A-Z]{3}$/', $code) || mb_strlen($name) < 2
                || mb_strlen($name) > 120
                || ! in_array($zone, \DateTimeZone::listIdentifiers(), true)
                || $wait === false
                || $wait < 15
                || $wait > 1440) {
                throw new \DomainException('راجع مطارات التوقف ومناطقها الزمنية ومدة الانتظار.');
            }
            $airports[] = [$code, $name, $zone];
        }
        $airports[] = $meta['to_airport'] ?? $this->flightAirportService->flightAirport((string) $post['city_to']);
        $segments = [];
        for ($i = 0; $i <= $stops; $i++) {
            $airline = (string) ($post['segment_airline'][$i] ?? '');
            $duration = filter_var($post['segment_duration'][$i] ?? null, FILTER_VALIDATE_INT);
            $number = trim((string) ($post['segment_number'][$i] ?? ''));
            if (! isset($this->flightsService->flightAirlines()[$airline])
                || $duration === false
                || $duration < 15
                || $duration > 1800
                || $number === ''
                || mb_strlen($number) > 20
                || $airports[$i][0] === $airports[$i + 1][0]) {
                throw new \DomainException('راجع شركة الطيران ورقم الرحلة ومدة كل مرحلة ومطاراتها.');
            }
            $segments[] = [
                'from' => $airports[$i],
                'to' => $airports[$i + 1],
                'airline' => $airline,
                'flight_number' => $number,
                'duration_minutes' => $duration,
                'layover_minutes' => $i < $stops ? (int) $post['connection_wait'][$i] : 0,
            ];
        }
        if (array_sum(array_column($segments, 'duration_minutes')) > 1800) {
            throw new \DomainException('إجمالي وقت الطيران يتجاوز 30 ساعة.');
        }

        return $segments;
    }

    public function flightAirportByCode(string $code): array
    {
        foreach ([
            'الرياض',
            'جدة',
            'الدمام',
            'القاهرة',
            'دبي',
            'أبوظبي',
            'إسطنبول',
            'لندن',
            'باريس',
            'روما',
            'بانكوك',
            'كوالالمبور',
            'الدوحة',
            'الكويت',
            'البحرين',
            'مسقط',
            'سنغافورة',
            'جاكرتا',
            'الدار البيضاء',
            'مراكش',
            'باكو',
            'تبليسي',
            'فيينا',
            'مدريد',
            'أثينا',
            'زيورخ',
            'أمستردام',
            'مانيلا',
            'طوكيو',
            'نيويورك',
            'المدينة',
            'أبها',
            'الطائف',
            'بيروت',
            'بالي',
            'الشارقة',
            'أنطاليا',
            'عمّان',
        ] as $city) {
            $airport = $this->flightAirportService->flightAirport($city);
            if ($airport[0] === $code) {
                return $airport;
            }
        }

        return [$code, $code, 'Asia/Riyadh'];
    }

    public function flightCarrierLogos(array $flight): string
    {
        $carriers = [];
        foreach ($flight['segments'] ?? [] as $segment) {
            $carriers[$segment['airline']] = $segment;
        }
        if (count($carriers) < 2) {
            return $this->flightsService->flightLogo($flight);
        }

        return $this->views->make(
            'shared.flight-connections.flight-carrier-logos.flight-carrier-logos',
            [
                'flightsService' => $this->flightsService,
                'carriers' => $carriers ?? null,
            ]
        )->render();
    }

    public function flightConnectionPreview(array $flight): string
    {
        if (! $flight['stops'] || empty($flight['segments'])) {
            return '';
        }
        $en = $this->siteContextService->currentLanguage() === 'en';
        $viewData = [];
        $viewData['connection-preview'] = ['en' => $en ?? null];
        foreach ($flight['segments'] as $index => $segment) {
            $segmentViewIndex1 = ($segmentViewIndex1 ?? -1) + 1;
            $viewData['segment-rows1'][$segmentViewIndex1]['connection-preview-step'] = [
                'segment' => $segment ?? null,
                'flightsService' => $this->flightsService,
            ];
            if ($index < count($flight['segments']) - 1) {
                $next = $flight['segments'][$index + 1];
                $different = $segment['airline'] !== $next['airline'];
                $viewData['segment-rows1'][$segmentViewIndex1]['connection-preview-wait'] = [
                    'flightsService' => $this->flightsService,
                    'segment' => $segment ?? null,
                    'en' => $en ?? null,
                    'different' => $different ?? null,
                    'next' => $next ?? null,
                ];
            }
        }

        return $this->views->make(
            'shared.flight-connections.flight-connection-preview.segment-time-note',
            ['bodySections' => $viewData ?? [], 'en' => $en ?? null]
        )->render();
    }

    // Each segment records its operating airline and elapsed flying time.
    public function flightSegmentTimeline(array $segments, \DateTimeImmutable $start): array
    {
        $result = [];
        foreach ($segments as $index => $segment) {
            $departure = $start->setTimezone(new \DateTimeZone($segment['from'][2]));
            $arrival = $departure->setTimezone(new \DateTimeZone('UTC'))->modify('+'.(int) $segment['duration_minutes'].' minutes')->setTimezone(new \DateTimeZone($segment['to'][2]));
            $code = $segment['airline'];
            $airline = $this->flightsService->flightAirlines()[$code] ?? ['name' => $segment['airline_name'] ??
                $code, 'color' => '#176581'];
            $result[] = array_merge(
                $segment,
                [
                    'airline_name' => $segment['airline_name'] ?? $airline['name'],
                    'color' => $airline['color'],
                    'logo' => $segment['logo_url'] ?? $airline['logo_url'] ??
                        'https://www.gstatic.com/flights/airline_logos/70px/'
                        .rawurlencode($code)
                        .'.png',
                    'departure' => $departure->format(DATE_ATOM),
                    'arrival' => $arrival->format(DATE_ATOM),
                    'layover_minutes' => $index < count($segments) - 1 ? (int) ($segment['layover_minutes'] ??
                        0) : 0,
                ]
            );
            $start = $arrival->setTimezone(new \DateTimeZone('UTC'))->modify('+'.$result[$index]['layover_minutes'].' minutes');
        }

        return $result;
    }

    public function flightSegmentsHtml(array $segments, bool $compact = false): string
    {
        if (! $segments) {
            return '';
        }
        $en = $this->siteContextService->currentLanguage() === 'en';
        $viewData = [];
        $viewData['flight-segments'] = true;
        foreach ($segments as $index => $segment) {
            $segmentViewIndex1 = ($segmentViewIndex1 ?? -1) + 1;
            $departure = new \DateTimeImmutable($segment['departure']);
            $arrival = new \DateTimeImmutable($segment['arrival']);
            $viewData['segment-rows1'][$segmentViewIndex1]['flight-segment'] = [
                'flightsService' => $this->flightsService,
                'segment' => $segment ?? null,
                'departure' => $departure ?? null,
                'arrival' => $arrival ?? null,
            ];
            if ($index < count($segments) - 1) {
                $viewData['segment-rows1'][$segmentViewIndex1]['segment-connection'] = [
                    'flightsService' => $this->flightsService,
                    'en' => $en ?? null,
                    'segment' => $segment ?? null,
                ];
                if ($segment['airline'] !== $segments[$index + 1]['airline']) {
                    $viewData['segment-rows1'][$segmentViewIndex1]['content'] = ['value' => ' · '
                    .($en ? 'Change of airline' : 'تغيير شركة الطيران')];
                }
                $viewData['segment-rows1'][$segmentViewIndex1]['content-2'] = true;
            }
        }

        return $this->views->make(
            'shared.flight-connections.flight-segments-html.muted',
            ['bodySections' => $viewData ?? [], 'en' => $en ?? null]
        )->render();
    }
}
