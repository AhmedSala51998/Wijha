<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;

#[Scoped]
final class FlightPlansService
{
    public function __construct(
        private readonly Session $session,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightScheduleService $flightScheduleService,
        private readonly FlightMealsService $flightMealsService,
        private readonly FlightsService $flightsService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function bookedFlightLegFacts(array $leg): string
    {
        $isEnglish = app()->getLocale() === 'en';
        $fare = $leg['fare'] ?? [];
        $stops = isset($leg['stops']) ? (int) $leg['stops'] : null;
        $route = $stops === null
            ? ($isEnglish ? 'Stop details unavailable' : 'تفاصيل التوقف غير متاحة')
            : ($stops === 0
                ? ($isEnglish ? 'Nonstop flight' : 'رحلة مباشرة بدون توقف')
                : ($isEnglish ? $stops.' stop(s)' : 'رحلة مع '.$stops.' توقف'));
        if ($stops > 0 && ! empty($leg['stop_airport'])) {
            $route .= $isEnglish ? ' · Stop airport: '.$leg['stop_airport'] : ' · مطار التوقف: '.$leg['stop_airport'];
        }
        if ($stops > 0 && ! empty($leg['layover_minutes'])) {
            $route .= ($isEnglish ? ' · Layover: ' : ' · مدة الانتظار: ')
                .$this->flightsService->flightDuration((int) $leg['layover_minutes']);
        }
        $cabin = isset($fare['cabin_bag'])
            ? ((float) $fare['cabin_bag'] > 0
                ? ($isEnglish ? 'Cabin bag: '.$fare['cabin_bag'].' kg' : 'حقيبة المقصورة: '.$fare['cabin_bag'].' كجم')
                : ($isEnglish ? 'No cabin bag included' : 'بدون حقيبة مقصورة مشمولة'))
            : ($isEnglish ? 'Cabin bag allowance unavailable' : 'وزن حقيبة المقصورة غير متاح');
        $checked = isset($fare['checked_bag'])
            ? ((float) $fare['checked_bag'] > 0
                ? ($isEnglish ? 'Checked baggage: '.$fare['checked_bag'].' kg' : 'الأمتعة المسجلة: '.$fare['checked_bag'].' كجم')
                : ($isEnglish ? 'No checked baggage included' : 'بدون أمتعة مسجلة مشمولة'))
            : ($isEnglish ? 'Checked baggage allowance unavailable' : 'وزن الأمتعة المسجلة غير متاح');

        return $this->views->make(
            'shared.flight-plans.booked-flight-leg-facts.booked-flight-facts',
            [
                'route' => $route ?? null,
                'cabin' => $cabin ?? null,
                'checked' => $checked ?? null,
                'pricingBaggageService' => $this->pricingBaggageService,
                'leg' => $leg ?? null,
                'flightMealsService' => $this->flightMealsService,
                'flightConnectionsService' => $this->flightConnectionsService,
                'isEnglish' => $isEnglish,
            ]
        )->render();
    }

    public function bookedFlightSummary(array $booking, bool $compact = false, bool $pdfAttachment = false): string
    {
        $data = json_decode((string) ($booking['flight_details'] ?? ''), true);
        if (! is_array($data) || empty($data['legs'])) {
            return '';
        }
        $legs = $data['legs'];
        $offerMeta = json_decode((string) ($booking['offer_flight_details'] ?? ''), true) ?: [];
        $facts = $this->bookedFlightLegFacts(...);

        if ($compact) {
            return $this->views->make('shared.flight-plans.booked-flight-summary.overview', [
                'legs' => $legs,
                'bookedFlightLegFacts' => $facts,
            ])->render();
        }

        $journeys = [];
        foreach ($legs as $number => $leg) {
            $legOfferMeta = (int) ($leg['offer_id'] ?? 0) === (int) ($booking['offer_id'] ?? 0) ? $offerMeta : [];
            $leg['from_terminal_name'] = ($leg['from_terminal_name'] ?? '') ?: ($legOfferMeta['from_terminal_name'] ?? '');
            $leg['from_terminal_number'] = ($leg['from_terminal_number'] ?? '') ?: ($legOfferMeta['from_terminal_number'] ?? '');
            $leg['to_terminal_name'] = ($leg['to_terminal_name'] ?? '') ?: ($legOfferMeta['to_terminal_name'] ?? '');
            $leg['to_terminal_number'] = ($leg['to_terminal_number'] ?? '') ?: ($legOfferMeta['to_terminal_number'] ?? '');
            $fare = $leg['fare'];
            $journeys[] = [
                'n' => $number,
                'leg' => $leg,
                'fare' => $fare,
                'departure' => new \DateTimeImmutable($leg['departure']),
                'arrival' => new \DateTimeImmutable($leg['arrival']),
                'fromAirportName' => $this->flightConnectionsService->flightAirportByCode((string) ($leg['from'] ?? ''))[1],
                'toAirportName' => $this->flightConnectionsService->flightAirportByCode((string) ($leg['to'] ?? ''))[1],
                'duration' => $this->flightsService->flightDuration((int) $leg['duration']),
                'flightNumber' => trim((string) ($leg['flight_number'] ?? '')),
                'airline' => trim((string) ($leg['airline'] ?? '')),
                'fareName' => trim((string) ($fare['name'] ?? '')),
                'isEnglish' => app()->getLocale() === 'en',
            ];
        }

        return $this->views->make('shared.flight-plans.booked-flight-summary.itinerary', [
            't' => $data['travelers'],
            'journeys' => $journeys,
            'flightsService' => $this->flightsService,
            'bookedFlightLegFacts' => $facts,
            'isEnglish' => app()->getLocale() === 'en',
            'pdfAttachment' => $pdfAttachment,
        ])->render();
    }

    /** Render the expanded route card used inside the customer's booking list. */
    public function accountBookingFlightSummary(array $booking): string
    {
        $data = json_decode((string) ($booking['flight_details'] ?? ''), true);
        if (! is_array($data) || empty($data['legs'])) {
            return '';
        }
        $offerMeta = json_decode((string) ($booking['offer_flight_details'] ?? ''), true) ?: [];

        $airlines = $this->flightsService->flightAirlines();
        $journeys = [];
        foreach ($data['legs'] as $number => $leg) {
            $legOfferMeta = (int) ($leg['offer_id'] ?? 0) === (int) ($booking['offer_id'] ?? 0) ? $offerMeta : [];
            $leg['from_terminal_name'] = ($leg['from_terminal_name'] ?? '') ?: ($legOfferMeta['from_terminal_name'] ?? '');
            $leg['from_terminal_number'] = ($leg['from_terminal_number'] ?? '') ?: ($legOfferMeta['from_terminal_number'] ?? '');
            $leg['to_terminal_name'] = ($leg['to_terminal_name'] ?? '') ?: ($legOfferMeta['to_terminal_name'] ?? '');
            $leg['to_terminal_number'] = ($leg['to_terminal_number'] ?? '') ?: ($legOfferMeta['to_terminal_number'] ?? '');
            $fare = $leg['fare'] ?? [];
            $code = (string) ($leg['airline_code'] ?? '');
            $airline = $airlines[$code] ?? [];
            $logoUrl = trim((string) ($airline['logo_url'] ?? ''));
            if ($logoUrl === '') {
                $logoUrl = 'https://www.gstatic.com/flights/airline_logos/70px/'.rawurlencode($code).'.png';
            }
            $fromCode = (string) ($leg['from'] ?? '');
            $toCode = (string) ($leg['to'] ?? '');
            $journeys[] = [
                'number' => (int) $number + 1,
                'fromCode' => $fromCode,
                'toCode' => $toCode,
                'fromAirport' => $this->flightConnectionsService->flightAirportByCode($fromCode)[1] ?? $fromCode,
                'toAirport' => $this->flightConnectionsService->flightAirportByCode($toCode)[1] ?? $toCode,
                'fromTerminalName' => (string) ($leg['from_terminal_name'] ?? ''),
                'fromTerminalNumber' => (string) ($leg['from_terminal_number'] ?? ''),
                'toTerminalName' => (string) ($leg['to_terminal_name'] ?? ''),
                'toTerminalNumber' => (string) ($leg['to_terminal_number'] ?? ''),
                'departure' => new \DateTimeImmutable((string) ($leg['departure'] ?? 'now')),
                'arrival' => new \DateTimeImmutable((string) ($leg['arrival'] ?? 'now')),
                'duration' => $this->flightsService->flightDuration((int) ($leg['duration'] ?? 0)),
                'airline' => (string) ($leg['airline'] ?? $airline['name'] ?? $code),
                'airlineCode' => $code,
                'airlineLogo' => $logoUrl,
                'flightNumber' => (string) ($leg['flight_number'] ?? $code),
                'fareName' => (string) ($fare['name'] ?? ''),
                'facts' => $this->bookedFlightLegFacts($leg),
            ];
        }

        return $this->views->make('site.account-ui.account-booking-card.flight-itinerary', [
            'journeys' => $journeys,
            'travelers' => $data['travelers'] ?? [],
            'siteContextService' => $this->siteContextService,
        ])->render();
    }

    public function flightCabins(): array
    {
        $rules = $this->pricingBaggageService->pricingRules();
        $out = [];
        foreach ([
            'economy' => 'السياحية',
            'premium' => 'السياحية المميزة',
            'business' => 'الأعمال',
            'first' => 'الأولى',
        ] as $key => $name) {
            $out[$key] = ['name' => $name, 'factor' => (float) $rules[$key.'_factor']];
        }

        return $out;
    }

    public function flightLowestPrice(
        array $offer,
        string $date,
        string $cabin = 'economy',
        bool $withBaggage = false,
    ): float {
        if ((($this->request->attributes->get('flight_search_fare_extras')[(int) $offer['id']] ?? null) !== null)) {
            $extra = $this->request->attributes->get('flight_search_fare_extras')[(int) $offer['id']][$withBaggage ? 'bags'
                : 'all'];

            return $extra === null ? 0 : round(
                ($this->travelBookingService->demoFlightPrice($offer, $date) + $extra) * $this->flightCabins()[$cabin]['factor'],
                2
            );
        }
        $prices = [];
        $factor = $this->flightCabins()[$cabin]['factor'];
        foreach ($this->flightsService->flightFares($offer, $date) as $fare) {
            if (! $withBaggage || $fare['checked_bag'] > 0) {
                $prices[] = round($fare['price'] * $factor, 2);
            }
        }

        return $prices ? min($prices) : 0;
    }

    public function flightPlan(string $token): ?array
    {
        $p = $this->session->get('portal.flight_plans')[$token] ?? null;

        return is_array($p) && ($p['expires'] ?? 0) > time() ? $p : null;
    }

    public function flightPlanTotal(array $plan): float
    {
        $total = 0;
        foreach ($plan['selected'] as $s) {
            $o = $this->travelBookingService->offer((int) $s['offer_id']);
            if (! $o || $o['kind'] !== 'flight') {
                throw new \DomainException('أحد عروض الرحلة لم يعد متاحًا.');
            }
            $total += $this->flightUnitPrice($o, $s['date'], $s['fare'], $plan['travelers']['cabin']) * ($plan['travelers']['adults'] + $plan['travelers']['children'] * (float) $this->pricingBaggageService
                    ->pricingRules()['child_factor'] + $plan['travelers']['infants'] * (float) $this
                    ->pricingBaggageService->pricingRules()['infant_factor']);
        }
        $total += $this->pricingBaggageService->baggageTotal($plan) + $this->flightMealsService->mealTotal($plan);
        if ($total > 99999999.98999999) {
            throw new \DomainException('الإجمالي يتجاوز الحد المسموح للحجز.');
        }

        return round($total, 2);
    }

    public function flightSnapshot(array $plan): array
    {
        $legs = [];
        foreach ($plan['selected'] as $n => $s) {
            $o = $this->travelBookingService->offer((int) $s['offer_id']);
            $f = $this->flightInfoService->flightInfo($o, $s['date']);
            $fare = $this->flightsService->flightFares($o, $s['date'])[$s['fare']];
            $legs[] = [
                'segments' => $f['segments'],
                'extra_baggage' => $plan['extra_baggage'][$n] ?? [],
                'meals' => $plan['meals'][$n] ?? [],
                'offer_id' => $o['id'],
                'title' => $o['title'],
                'title_en' => $o['title_en'] ?? null,
                'date' => $s['date'],
                'fare_key' => $s['fare'],
                'fare' => $fare,
                'airline_code' => $f['airline'],
                'airline' => $f['airline_name'],
                'flight_number' => $f['flight_number'],
                'departure' => $f['departure']->format(DATE_ATOM),
                'arrival' => $f['arrival']->format(DATE_ATOM),
                'from' => $f['from'][0],
                'to' => $f['to'][0],
                'from_terminal_name' => $f['from_terminal_name'],
                'from_terminal_number' => $f['from_terminal_number'],
                'to_terminal_name' => $f['to_terminal_name'],
                'to_terminal_number' => $f['to_terminal_number'],
                'duration' => $f['duration'],
                'stops' => $f['stops'],
                'stop_airport' => $f['stop_airport'],
                'layover_minutes' => $f['layover'],
                'aircraft' => $f['aircraft'],
                'unit_price' => $this->flightUnitPrice($o, $s['date'], $s['fare'], $plan['travelers']['cabin']),
            ];
        }

        return [
            'trip' => $plan['trip'],
            'travelers' => $plan['travelers'],
            'pricing_rules' => $this->pricingBaggageService->pricingRules(),
            'extra_baggage_total' => $this->pricingBaggageService->baggageTotal($plan),
            'meal_total' => $this->flightMealsService->mealTotal($plan),
            'legs' => $legs,
        ];
    }

    /** Flight selections remain in this browser session until the booking is saved. */
    public function flightTravelers(array $input): array
    {
        $a = max(1, min(6, (int) ($input['adults'] ?? $input['guests'] ?? 1)));
        $c = max(0, min(6 - $a, (int) ($input['children'] ?? 0)));
        $i = max(0, min($a, 6 - $a - $c, (int) ($input['infants'] ?? 0)));
        $cabin = (string) ($input['cabin'] ?? 'economy');
        if (! isset($this->flightCabins()[$cabin])) {
            $cabin = 'economy';
        }

        return ['adults' => $a, 'children' => $c, 'infants' => $i, 'cabin' => $cabin];
    }

    public function flightUnitPrice(
        array $offer,
        string $date,
        string $fare,
        string $cabin,
    ): float {
        return round(
            $this->flightsService->flightFarePrice($offer, $date, $fare) * $this->flightCabins()[$cabin]['factor'],
            2
        );
    }

    public function validateFlightPlan(array $plan, bool $complete = true): void
    {
        if ($complete && count($plan['selected']) !== count($plan['routes'])) {
            throw new \DomainException('أكمل اختيار كل رحلات الحجز.');
        }
        $previous = null;
        foreach ($plan['selected'] as $s) {
            if (! $this->siteContextService->validDate($s['date'])
                || $s['date'] < date('Y-m-d')) {
                throw new \DomainException('أحد تواريخ الرحلة أصبح في الماضي. أعد البحث.');
            }
            $o = $this->travelBookingService->offer((int) $s['offer_id']);
            if (! $o || $o['kind'] !== 'flight') {
                throw new \DomainException('أحد العروض لم يعد متاحًا.');
            }
            $f = $this->flightInfoService->flightInfo($o, $s['date']);
            if (! $this->flightScheduleService->isAvailable($o, $s['date'])) {
                throw new \DomainException('موعد الرحلة انتهى أو لا تعمل الرحلة في التاريخ المحدد. اختر موعدًا آخر.');
            }
            if ($previous && $f['departure'] <= $previous) {
                throw new \DomainException('توجد رحلات متداخلة في مواعيد الحجز.');
            }
            $previous = $f['arrival'];
        }
    }
}
