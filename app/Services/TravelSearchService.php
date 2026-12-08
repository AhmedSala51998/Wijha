<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class TravelSearchService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightScheduleService $flightScheduleService,
        private readonly FlightMealsService $flightMealsService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightSelectionService $flightSelectionService,
        private readonly FlightsService $flightsService,
        private readonly PrimeFlightSearchDatesService $primeFlightSearchDatesService,
        private readonly SiteContextService $siteContextService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly TravelAccountService $travelAccountService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function showFlightPanels(): Response
    {
        $this->response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $this->response->headers->set('Cache-Control', 'private, no-store');
        $planToken = (string) ($this->request->query('plan') ?? '');
        $plan = $this->flightPlansService->flightPlan($planToken);
        $step = filter_var($this->request->query('step') ?? null, FILTER_VALIDATE_INT);
        $o = $this->travelBookingService->offerFromUrl(
            (string) ($this->request->query('slug') ?? ''),
            $this->siteContextService->queryId('offers', 'id'),
        );
        if (! $plan || $step === false || $step < 0
            || $step >= count($plan['routes'])
            || $step > count($plan['selected'])
            || ! $o
            || $o['kind'] !== 'flight') {
            $this->response->setStatusCode(404);
            $this->response->setContent($this->bookingLifecycleService->text(
                'travel.unable_to_load_flight_details_refresh_your_search_and_try_again'
            ));
            throw new HttpResponseException($this->response);
        }
        $route = $plan['routes'][$step];
        $searchDate = $route['date'];
        $f = $this->flightInfoService->flightInfo($o, $searchDate);
        $matches = fn (string $city, string $query, string $code): bool => $query === '' || mb_stripos($city,
            $query) !== false
            || strcasecmp($code, $query) === 0;
        if (! $matches($o['city_from'], $route['from'], $f['from'][0])
            || ! $matches($o['city_to'], $route['to'], $f['to'][0])) {
            $this->response->setStatusCode(404);
            throw new HttpResponseException($this->response);
        }
        $fares = $this->flightsService->flightFares($o, $searchDate);
        foreach ($fares as $key => &$fare) {
            $fare['price'] = $this->flightPlansService->flightUnitPrice($o, $searchDate, $key, $plan['travelers']['cabin']);
        }
        unset($fare);
        $left = $this->travelBookingService->remainingSeats($o, $searchDate);
        $pageData = [];
        /* Shared fare and itinerary content; variables come from a validated flight search. */
        $pageData['flight-fares-panel'] = ['o' => $o ?? null];
        foreach ($fares as $key => $fare) {
            $pageData['fare-rows1'][] = [
                'key' => $key ?? null,
                'fare' => $fare ?? null,
                'travelBookingService' => $this->travelBookingService,
                'left' => $left ?? null,
                'plan' => $plan ?? null,
                'siteContextService' => $this->siteContextService,
                'planToken' => $planToken ?? null,
                'step' => $step ?? null,
                'o' => $o ?? null,
                'flightsService' => $this->flightsService,
                'flightMealsService' => $this->flightMealsService,
            ];
        }
        $pageData['flight-details-dialog'] = [
            'o' => $o ?? null,
            'flightConnectionsService' => $this->flightConnectionsService,
            'f' => $f ?? null,
            'flightsService' => $this->flightsService,
        ];
        $html = $this->views->make(
            'site.travel-search.show-flight-panels.page-markup',
            ['sections' => $pageData ?? []],
        )->render();
        $base = $this->siteContextService->basePath();
        $this->response->setContent(str_replace(
            ['href="/', 'action="/', 'src="/'],
            [
                'href="'.$base.'/',
                'action="'.$base.'/',
                'src="'.$base.'/',
            ],
            $html
        ));
        throw new HttpResponseException($this->response);

        return $this->response;
    }

    public function showFlightResults(): Response
    {
        $this->response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $this->response->headers->set('Cache-Control', 'private, no-store');
        $planToken = (string) ($this->request->query('plan') ?? '');
        $plan = $this->flightPlansService->flightPlan($planToken);
        $step = filter_var($this->request->query('step') ?? null, FILTER_VALIDATE_INT);
        $raw = explode(',', (string) ($this->request->query('ids') ?? ''));
        if (! $plan || $step === false || $step < 0
            || $step >= count($plan['routes'])
            || $step > count($plan['selected'])
            || count($raw) > 24) {
            $this->response->setStatusCode(400);
            throw new HttpResponseException($this->response);
        }
        $ids = [];
        foreach ($raw as $id) {
            if (! ctype_digit($id) || (int) $id < 1) {
                $this->response->setStatusCode(400);
                throw new HttpResponseException($this->response);
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));
        $route = $plan['routes'][$step];
        $searchDate = $route['date'];
        $q = $this->connection->table('offers')
            ->where('active', 1)
            ->where('kind', 'flight')
            ->whereIn('id',
                $ids)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $offers = $q->all();
        $this->primeFlightSearchDatesService->primeFlightSearchDates($offers, $searchDate, $searchDate);
        $this->siteSettingsService->primeFlightSearchSeats($offers, $searchDate);
        $matches = fn (string $city, string $query, string $code): bool => $query === '' || mb_stripos($city,
            $query) !== false
            || strcasecmp($code, $query) === 0;
        $byId = [];
        foreach ($offers as $o) {
            $f = $this->flightInfoService->flightInfo($o, $searchDate);
            if (! $matches($o['city_from'], $route['from'], $f['from'][0])
                || ! $matches($o['city_to'], $route['to'], $f['to'][0])
                || ! $this->flightScheduleService->isAvailable($o, $searchDate)) {
                $this->response->setStatusCode(404);
                throw new HttpResponseException($this->response);
            }
            $byId[$o['id']] = $o;
        }
        if (count($byId) !== count($ids)) {
            $this->response->setStatusCode(404);
            throw new HttpResponseException($this->response);
        }
        $pageData = [];
        $eagerPanels = false;
        foreach ($ids as $id) {
            $idViewIndex1 = ($idViewIndex1 ?? -1) + 1;
            $o = $byId[$id];
            $f = $this->flightInfoService->flightInfo($o, $searchDate);
            $fares = $this->flightsService->flightFares($o, $searchDate);
            foreach ($fares as $fk => &$fv) {
                $fv['price'] = $this->flightPlansService->flightUnitPrice($o, $searchDate, $fk, $plan['travelers']['cabin']);
            }
            unset($fv);
            $bagFares = array_filter($fares, fn ($fare) => $fare['checked_bag'] > 0);
            $bagPrice = $bagFares ? min(array_column($bagFares, 'price')) : 0;
            $left = $this->travelBookingService->remainingSeats($o, $searchDate);
            $nextDays = (int) $f['departure']->setTime(0, 0)->diff($f['arrival']->setTime(0, 0))->format('%r%a');
            $pageData['id-rows1'][$idViewIndex1]['flight-card'] = [
                'o' => $o ?? null,
                'fares' => $fares ?? null,
                'bagPrice' => $bagPrice ?? null,
                'bagFares' => $bagFares ?? null,
                'f' => $f ?? null,
                'flightConnectionsService' => $this->flightConnectionsService,
                'travelAccountService' => $this->travelAccountService,
                'searchDate' => $searchDate ?? null,
                'flightsService' => $this->flightsService,
                'nextDays' => $nextDays ?? null,
                'siteContextService' => $this->siteContextService,
                'left' => $left ?? null,
            ];
            if (! empty($eagerPanels)) {
                /* Shared fare and itinerary content; variables come from a validated flight search. */
                $pageData['id-rows1'][$idViewIndex1]['flight-fares-panel'] = ['o' => $o ?? null];
                foreach ($fares as $key => $fare) {
                    $pageData['id-rows1'][$idViewIndex1]['fare-rows2'][] = [
                        'key' => $key ?? null,
                        'fare' => $fare ?? null,
                        'travelBookingService' => $this->travelBookingService,
                        'left' => $left ?? null,
                        'plan' => $plan ?? null,
                        'siteContextService' => $this->siteContextService,
                        'planToken' => $planToken ?? null,
                        'step' => $step ?? null,
                        'o' => $o ?? null,
                        'flightsService' => $this->flightsService,
                        'flightMealsService' => $this->flightMealsService,
                    ];
                }
                $pageData['id-rows1'][$idViewIndex1]['flight-details-dialog'] = [
                    'o' => $o ?? null,
                    'flightConnectionsService' => $this->flightConnectionsService,
                    'f' => $f ?? null,
                    'flightsService' => $this->flightsService,
                ];
            } else {
                $pageData['id-rows1'][$idViewIndex1]['div'] = true;
            }
            $pageData['id-rows1'][$idViewIndex1]['content'] = true;
        }
        $html = $this->views->make(
            'site.travel-search.show-flight-results.page-markup',
            ['sections' => $pageData ?? []],
        )->render();
        $base = $this->siteContextService->basePath();
        $this->response->setContent(str_replace(
            ['href="/', 'action="/', 'src="/'],
            [
                'href="'.$base.'/',
                'action="'.$base.'/',
                'src="'.$base.'/',
            ],
            $html
        ));
        throw new HttpResponseException($this->response);

        return $this->response;
    }

    public function showFlightSelect(): Response
    {
        return $this->flightSelectionService->flightSelection();
    }

    public function showOffer(): Response
    {
        $o = $this->travelBookingService->offerFromUrl(
            (string) ($this->request->query('slug') ?? ''),
            $this->siteContextService->queryId('offers', 'id'),
        );
        $selectedDate = (string) ($this->request->query('date') ?? '');
        $selectedEnd = (string) ($this->request->query('end') ?? '');
        $selectedGuests = max(1, min(6, (int) ($this->request->query('guests') ?? 1)));
        if (! $this->siteContextService->validDate($selectedDate)) {
            $selectedDate = '';
        }
        if (! $o) {
            $this->response->setStatusCode(404);

            return $this->portalLayoutService->page(
                'غير موجود',
                $this->views->make('site.travel-search.show-offer.shell')
            );
        }
        if ($o['kind'] === 'flight') {
            $this->travelBookingService->redirect(
                $this->siteContextService->url(
                    '/search', [
                        'kind' => 'flight',
                        'from' => $o['city_from'],
                        'to' => $o['city_to'],
                        'date' => $selectedDate ?: date('Y-m-d'),
                        'guests' => $selectedGuests,
                        'focus' => $o['id'],
                    ]
                )
            );
        }
        $pageMarkup = $this->views->make(
            'site.travel-search.show-offer.shell-2',
            [
                'o' => $o ?? null,
                'selectedDate' => $selectedDate ?? null,
                'travelBookingService' => $this->travelBookingService,
                'siteContextService' => $this->siteContextService,
                'selectedEnd' => $selectedEnd ?? null,
                'selectedGuests' => $selectedGuests ?? null,
            ]
        );

        return $this->portalLayoutService->page($o['title'], $pageMarkup);
    }

    public function showSearch(): Response
    {
        if (($this->request->query('kind') ?? '') === 'flight') {
            $kind = 'flight';
            $planToken = (string) ($this->request->query('plan') ?? '');
            $plan = $this->flightPlansService->flightPlan($planToken);
            $step = max(0, (int) ($this->request->query('step') ?? 0));
            if (! $plan) {
                try {
                    $planToken = $this->flightSelectionService->newFlightPlan($this->request->query());
                    $plan = $this->flightPlansService->flightPlan($planToken);
                    $step = 0;
                } catch (\DomainException $e) {
                    $message = match ($e->getMessage()) {
                        'اختر تاريخ سفر صحيحًا.' => $this->bookingLifecycleService->serviceText(
                            'اختر تاريخ سفر صحيحًا.', 'Choose a valid travel date.'
                        ),
                        'اختر تاريخ العودة بعد المغادرة.' => $this->bookingLifecycleService->serviceText(
                            'اختر تاريخ عودة لا يسبق تاريخ المغادرة.', 'Choose a return date on or after departure.'
                        ),
                        'أكمل المدن والتواريخ المتتابعة لكل وجهات الرحلة.' => $this->bookingLifecycleService->serviceText(
                            'أكمل المدن والتواريخ المتتابعة لكل وجهات الرحلة.',
                            'Enter a city and a valid date for each leg, in travel order.'
                        ),
                        'أضف وجهة أخرى للرحلة متعددة الوجهات.' => $this->bookingLifecycleService->serviceText(
                            'أضف وجهة أخرى للرحلة متعددة الوجهات.', 'Add another destination to your multi-city trip.'
                        ),
                        'حدد مدينتي المغادرة والوصول.' => $this->bookingLifecycleService->serviceText(
                            'حدد مدينتي المغادرة والوصول.', 'Choose both departure and arrival cities.'
                        ),
                        default => $this->bookingLifecycleService->serviceText(
                            'راجع بيانات الرحلة وحاول البحث مرة أخرى.',
                            'Check the trip details and try your search again.'
                        ),
                    };
                    return $this->portalLayoutService->page(
                        $this->bookingLifecycleService->serviceText('راجع بيانات البحث', 'Check your search details'),
                        $this->views->make('site.travel-search.flights-search.shell', [
                            'bookingLifecycleService' => $this->bookingLifecycleService,
                            'message' => $message,
                            'searchUrl' => $this->siteContextService->url('/search', ['kind' => 'flight']),
                        ])
                    );
                }
            }
            // A changed passenger count from the search controls must update the
            // session plan too; otherwise the old plan silently overwrites it.
            $requestedGuests = $this->request->query('guests');
            if ($requestedGuests !== null && is_numeric($requestedGuests)) {
                $requestedGuests = max(1, min(6, (int) $requestedGuests));
                $plannedGuests = (int) ($plan['travelers']['adults'] ?? 1)
                    + (int) ($plan['travelers']['children'] ?? 0)
                    + (int) ($plan['travelers']['infants'] ?? 0);
                if ($requestedGuests !== $plannedGuests) {
                    $cabin = $plan['travelers']['cabin'] ?? 'economy';
                    $plan['travelers'] = [
                        'adults' => $requestedGuests,
                        'children' => 0,
                        'infants' => 0,
                        'cabin' => $cabin,
                    ];
                    // Flight selections and add-ons may depend on traveler count.
                    $plan['selected'] = [];
                    $flightPlansValues = $this->session->get('portal.flight_plans', []);
                    $flightPlansValues[$planToken] = $plan;
                    $this->session->put('portal.flight_plans', $flightPlansValues);
                }
            }
            $step = min($step, count($plan['routes']) - 1, count($plan['selected']));
            $route = $plan['routes'][$step];
            if ((($this->request->query('date') ?? null) !== null)
                && $this->siteContextService->validDate((string) $this->request->query('date'))
                && $this->request->query('date') >= date('Y-m-d')) {
                $newDay = (string) $this->request->query('date');
                if ($step > 0 && $newDay < $plan['routes'][$step - 1]['date']
                    || $step + 1 < count($plan['routes'])
                        && $newDay > $plan['routes'][$step + 1]['date']) {
                    throw new \DomainException('اختر تاريخًا متتابعًا مع باقي رحلات الحجز.');
                }
                $route['date'] = $newDay;
                $plan['routes'][$step] = $route;
                $plan['selected'] = array_slice($plan['selected'], 0, $step);
                $flightPlansValues = $this->session->get('portal.flight_plans', []);
                $flightPlansValues[$planToken] = $plan;
                $this->session->put('portal.flight_plans', $flightPlansValues);
            }
            $this->request->query->set('from', $route['from']);
            $this->request->query->set('to', $route['to']);
            $this->request->query->set('date', $route['date']);
            $this->request->query->set('guests', $plan['travelers']['adults'] + $plan['travelers']['children'] +
                $plan['travelers']['infants']);
            $searchDate = (string) ($this->request->query('date') ?? '');
            if (! $this->siteContextService->validDate($searchDate)
                || $searchDate < date('Y-m-d')) {
                $searchDate = date('Y-m-d');
            }
            $searchGuests = max(1, min(6, (int) ($this->request->query('guests') ?? 1)));
            $from = trim((string) ($this->request->query('from') ?? ''));
            $to = trim((string) ($this->request->query('to') ?? ''));
            $airlineQuery = $this->request->query('airlines', $this->request->query('airline', ''));
            $selectedAirlines = is_string($airlineQuery) ? array_values(array_unique(array_filter(
                array_map(static fn (string $code): string => strtoupper(trim($code)), explode(',', $airlineQuery)),
                static fn (string $code): bool => preg_match('/^[A-Z0-9]{2,3}$/D', $code) === 1,
            ))) : [];
            $all = $this->connection->table('offers')
                ->where('active', 1)
                ->where('kind', 'flight')
                ->orderByRaw('price ASC')
                ->get()
                ->map(static fn (object $row): array => (array) $row)->all();
            $matches = function (string $city, string $query, string $code): bool {
                return $query === '' || mb_stripos($city, $query) !== false
                    || strcasecmp($code, $query) === 0;
            };
            $calendarOffers = array_values(
                array_filter(
                    $all,
                    function ($o) use ($matches, $from, $to, $searchDate, $selectedAirlines) {
                        $f = $this->flightInfoService->flightInfo($o, $searchDate);
                        $airlineMatches = ! $selectedAirlines
                            || array_intersect($selectedAirlines, $f['airline_codes']) !== [];

                        return $matches((string) $o['city_from'], $from, $f['from'][0])
                            && $matches($o['city_to'], $to, $f['to'][0])
                            && $airlineMatches;
                    }
                )
            );
            $offers = array_values(array_filter(
                $calendarOffers,
                fn (array $offer): bool => $this->flightScheduleService->isAvailable($offer, $searchDate),
            ));
            if ($this->request->boolean('refresh_flights')) {
                usort(
                    $offers,
                    fn ($a, $b) => $this->travelBookingService->demoFlightPrice($a, $searchDate) <=> $this
                        ->travelBookingService->demoFlightPrice($b, $searchDate)
                );
                $freshFlightIndex = [];
                foreach ($offers as $offer) {
                    $info = $this->flightInfoService->flightInfo($offer, $searchDate);
                    $fares = $this->flightsService->flightFares($offer, $searchDate);
                    $farePrices = $bagPrices = [];
                    foreach ($fares as $fareKey => $fare) {
                        $farePrice = $this->flightPlansService->flightUnitPrice(
                            $offer,
                            $searchDate,
                            $fareKey,
                            $plan['travelers']['cabin'],
                        );
                        $farePrices[] = $farePrice;
                        if ($fare['checked_bag'] > 0) {
                            $bagPrices[] = $farePrice;
                        }
                    }
                    if (! $farePrices) {
                        continue;
                    }
                    $freshFlightIndex[] = [
                        'flightId' => (string) $offer['id'],
                        'price' => min($farePrices),
                        'bagPrice' => $bagPrices ? min($bagPrices) : 0,
                        'hasBaggage' => $bagPrices ? '1' : '0',
                        'duration' => $info['duration'],
                        'stops' => $info['stops'],
                        'airlines' => implode(',', $info['airline_codes']),
                        'departSlot' => intdiv((int) $info['departure']->format('H'), 6),
                        'arriveSlot' => intdiv((int) $info['arrival']->format('H'), 6),
                        'departAirport' => $info['from'][0],
                        'arriveAirport' => $info['to'][0],
                    ];
                }
                usort(
                    $freshFlightIndex,
                    fn ($a, $b) => $a['price'] <=> $b['price']
                        ?: (int) $a['flightId'] <=> (int) $b['flightId']
                );
                $this->response->headers->set('Content-Type', 'application/json; charset=UTF-8');
                $this->response->headers->set('Cache-Control', 'private, no-store, max-age=0');
                $this->response->setContent(json_encode(
                    ['flights' => $freshFlightIndex],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ));

                return $this->response;
            }
            // Only load dated prices used by this search and its 90-day fare calendar.
            // Older code loaded every date for every matching flight into memory.
            $calendarToday = new \DateTimeImmutable('today');
            $calendarChosen = $this->siteContextService->validDate($searchDate)
                && $searchDate >= $calendarToday->format('Y-m-d') ? $searchDate : $calendarToday->format('Y-m-d');
            $calendarStartText = (string) ($this->request->query('start') ?? '');
            $calendarStart = $this->siteContextService->validDate($calendarStartText)
                && $calendarStartText >= $calendarToday->format('Y-m-d')
                ? new \DateTimeImmutable($calendarStartText)
                : $calendarToday;
            if ($calendarChosen < $calendarStart->format('Y-m-d')
                || $calendarChosen > $calendarStart->modify('+89 days')->format('Y-m-d')) {
                $calendarStart = new \DateTimeImmutable($calendarChosen);
            }
            $calendarFirstDay = $calendarStart->format('Y-m-d');
            $calendarLastDay = $calendarStart->modify('+89 days')->format('Y-m-d');
            $this->primeFlightSearchDatesService->primeFlightSearchDates(
                $calendarOffers,
                min($searchDate, $calendarFirstDay),
                max($searchDate, $calendarLastDay),
            );
            $this->siteSettingsService->primeFlightSearchSeats($offers, $searchDate);
            usort(
                $offers,
                fn ($a, $b) => $this->travelBookingService->demoFlightPrice($a, $searchDate) <=> $this
                    ->travelBookingService->demoFlightPrice($b, $searchDate)
            );
            $airlines = $departureAirports = $arrivalAirports = [];
            foreach ($offers as $o) {
                $f = $this->flightInfoService->flightInfo($o, $searchDate);
                foreach ($f['segments'] ?: [$f] as $carrier) {
                    $airlines[$carrier['airline']] = $carrier;
                }
                $departureAirports[$f['from'][0]] = $f['from'][1];
                $arrivalAirports[$f['to'][0]] = $f['to'][1];
            }
            $prices = array_map(
                fn ($o) => $this->flightPlansService->flightLowestPrice($o, $searchDate, $plan['travelers']['cabin']),
                $offers
            );
            $allFarePrices = [];
            foreach ($offers as $priceOffer) {
                foreach ($this->flightsService->flightFares($priceOffer, $searchDate) as $pk => $pf) {
                    $allFarePrices[] = $this->flightPlansService->flightUnitPrice($priceOffer, $searchDate, $pk,
                        $plan['travelers']['cabin']);
                }
            }
            $maxPrice = $allFarePrices ? max($allFarePrices) : 10000;
            $minPrice = $prices ? min($prices) : 0;
            // Lightweight index for filtering all results without rendering thousands of cards.
            $flightIndexData = [];
            foreach ($offers as $o) {
                $f = $this->flightInfoService->flightInfo($o, $searchDate);
                $fares = $this->flightsService->flightFares($o, $searchDate);
                $farePrices = $bagPrices = [];
                foreach ($fares as $key => $fare) {
                    $value = $this->flightPlansService->flightUnitPrice($o, $searchDate, $key, $plan['travelers']['cabin']);
                    $farePrices[] = $value;
                    if ($fare['checked_bag'] > 0) {
                        $bagPrices[] = $value;
                    }
                }
                $flightIndexData[] = [
                    'flightId' => (string) $o['id'],
                    'price' => min($farePrices),
                    'bagPrice' => $bagPrices ? min($bagPrices) : 0,
                    'hasBaggage' => $bagPrices ? '1' : '0',
                    'duration' => $f['duration'],
                    'stops' => $f['stops'],
                    'airlines' => implode(',', $f['airline_codes']),
                    'departSlot' => intdiv((int) $f['departure']->format('H'), 6),
                    'arriveSlot' => intdiv((int) $f['arrival']->format('H'), 6),
                    'departAirport' => $f['from'][0],
                    'arriveAirport' => $f['to'][0],
                ];
            }
            usort(
                $flightIndexData,
                fn ($a, $b) => $a['price'] <=> $b['price'] ?: (int) $a['flightId'] <=> (int) $b['flightId']
            );
            $initialIds = array_flip(array_column(array_slice($flightIndexData, 0, 24), 'flightId'));
            $initialOffers = array_values(array_filter($offers, fn ($o) => isset($initialIds[$o['id']])));
            usort(
                $initialOffers,
                fn ($a, $b) => $initialIds[$a['id']] <=> $initialIds[$b['id']]
            );
            $en = $this->siteContextService->currentLanguage() === 'en';
            $pageData = [];
            $pageData['flight-search-page'] = [
                'planToken' => $planToken ?? null,
                'step' => $step ?? null,
                'input' => $this->request,
                'plan' => $plan ?? null,
            ];
            $flightControlInput = array_merge(
                $this->request->query(),
                $plan['travelers'],
                [
                    'trip' => $plan['trip'],
                    'from' => $plan['routes'][0]['from'],
                    'to' => $plan['routes'][0]['to'],
                    'date' => $plan['routes'][0]['date'],
                    'return_date' => $plan['routes'][1]['date'] ?? '',
                    'direct' => $plan['direct'] ?? false,
                    'baggage' => $plan['baggage'] ?? false,
                ]
            );
            $flightControlInput['leg_from'] = $flightControlInput['leg_to'] = $flightControlInput['leg_date'] =
                [];
            if ($plan['trip'] === 'multi') {
                foreach (array_slice($plan['routes'], 1) as $r) {
                    $flightControlInput['leg_from'][] = $r['from'];
                    $flightControlInput['leg_to'][] = $r['to'];
                    $flightControlInput['leg_date'][] = $r['date'];
                }
            }
            $controlInput = $flightControlInput ?? $this->request->query();
            $travelers = $this->flightPlansService->flightTravelers($controlInput);
            $trip = in_array($controlInput['trip'] ?? '', ['return', 'multi'], true) ? $controlInput['trip'] :
                'oneway';
            $pageData['flight-controls'] = [
                'trip' => $trip ?? null,
                'controlInput' => $controlInput ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'flightsService' => $this->flightsService,
            ];
            foreach ([
                'adults' => ['البالغون', '12 سنة فأكثر', 1],
                'children' => ['الأطفال', 'من سنتين إلى 11 سنة', 0],
                'infants' => ['الرضّع', 'أقل من سنتين', 0],
            ] as $key => $v) {
                $pageData['v-rows1'][] = [
                    'v' => $v ?? null,
                    'key' => $key ?? null,
                    'travelers' => $travelers ?? null,
                ];
            }
            $pageData['traveler-limit'] = true;
            foreach ($this->flightPlansService->flightCabins() as $key => $c) {
                $pageData['c-rows2'][] = [
                    'key' => $key ?? null,
                    'travelers' => $travelers ?? null,
                    'c' => $c ?? null,
                ];
            }
            $pageData['fare-select'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'trip' => $trip ?? null,
            ];
            foreach ((array) ($controlInput['leg_from'] ?? []) as $n => $city) {
                $pageData['city-rows3'][] = [
                    'city' => $city ?? null,
                    'controlInput' => $controlInput ?? null,
                    'n' => $n ?? null,
                ];
            }
            $pageData['flight-link'] = ['trip' => $trip ?? null];
            $pageData['flight-cities'] = true;
            foreach (array_unique(
                array_merge(array_column($all, 'city_from'), array_column($all, 'city_to'))
            ) as $city) {
                $pageData['city-rows4'][] = ['city' => $city ??
                null];
            }
            $pageData['shell-2'] = [
                'plan' => $plan ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'offers' => $offers ?? null,
                'en' => $en ?? null,
            ];
            foreach ($airlines as $code => $airline) {
                $pageData['airline-rows5'][] = [
                    'code' => $code ?? null,
                    'flightsService' => $this->flightsService,
                    'airline' => $airline ?? null,
                    'selectedAirlines' => $selectedAirlines ?? [],
                ];
            }
            $pageData['flight-filter'] = [
                'siteContextService' => $this->siteContextService,
                'from' => $from ?? null,
            ];
            foreach ([
                '0' => 'قبل 6 ص ☀',
                '1' => '6 ص - 12 ظ ☀',
                '2' => '12 ظ - 6 م ☀',
                '3' => 'بعد 6 م ☾',
            ] as $slot => $label) {
                $pageData['label-rows6'][] = ['slot' => $slot ?? null, 'label' => $label ?? null];
            }
            $pageData['time-filter-grid'] = [
                'siteContextService' => $this->siteContextService,
                'to' => $to ?? null,
            ];
            foreach ([
                '0' => 'قبل 6 ص ☀',
                '1' => '6 ص - 12 ظ ☀',
                '2' => '12 ظ - 6 م ☀',
                '3' => 'بعد 6 م ☾',
            ] as $slot => $label) {
                $pageData['label-rows7'][] = ['slot' => $slot ?? null, 'label' => $label ?? null];
            }
            $pageData['flight-filter-2'] = ['from' => $from ?? null];
            foreach ($departureAirports as $code => $name) {
                $pageData['name-rows8'][] = ['code' => $code ?? null, 'name' => $name ?? null];
            }
            $pageData['h3'] = ['to' => $to ?? null];
            foreach ($arrivalAirports as $code => $name) {
                $pageData['name-rows9'][] = ['code' => $code ?? null, 'name' => $name ?? null];
            }
            $pageData['flight-filter-3'] = [
                'travelBookingService' => $this->travelBookingService,
                'minPrice' => $minPrice ?? null,
                'maxPrice' => $maxPrice ?? null,
            ];
            if (count($plan['routes']) > 1) {
                $pageData['flight-steps'] = true;
                foreach ($plan['routes'] as $n => $r) {
                    $pageData['r-rows10'][] = ['n' => $n ?? null, 'step' => $step ?? null, 'r' => $r ?? null];
                }
                $pageData['content'] = true;
            }
            $pageData['flight-results-tools'] = [
                'travelBookingService' => $this->travelBookingService,
                'minPrice' => $minPrice ?? null,
            ];
            /** @var array $offers */
            $today = new \DateTimeImmutable('today');
            $chosen = $this->siteContextService->validDate($searchDate)
                && $searchDate >= $today->format('Y-m-d') ? $searchDate : $today->format('Y-m-d');
            $startText = (string) ($this->request->query('start') ?? '');
            $start = $this->siteContextService->validDate($startText)
                && $startText >= $today->format('Y-m-d') ? new \DateTimeImmutable($startText) : $today;
            if ($chosen < $start->format('Y-m-d')
                || $chosen > $start->modify('+89 days')->format('Y-m-d')) {
                $start = new \DateTimeImmutable($chosen);
            }
            $langEn = $this->siteContextService->currentLanguage() === 'en';
            $days = [];
            $calendarFactor = isset($plan) ? $this->flightPlansService->flightCabins()[$plan['travelers']['cabin']]['factor'] : 1;
            $calendarFareKind = ! empty($plan['baggage']) ? 'bags' : 'all';
            // These dates are already validated. Use the request's batch-loaded price rows
            // instead of rebuilding cabin arrays and date objects for every offer/day pair.
            $calendarPrice = function (array $offer, string $day) use ($calendarFactor, $calendarFareKind,
                $plan): float {
                if (! $this->flightScheduleService->isAvailable($offer, $day)) {
                    return 0;
                }
                $id = (int) $offer['id'];
                if ((isset($plan) && ($this->request->attributes->get('flight_search_fare_extras')[$id] ?? null) !== null && ($this->request->attributes->get('flight_search_dates')[$id] ?? null) !== null)) {
                    $extra = $this->request->attributes->get('flight_search_fare_extras')[$id][$calendarFareKind];
                    if ($extra === null) {
                        return 0;
                    }
                    $base = max(
                        0.01,
                        round(
                            (float) ($this->request->attributes->get('flight_search_dates')[$id][$day]['price'] ?? $offer['price']),
                            2
                        )
                    );

                    return round(($base + $extra) * $calendarFactor, 2);
                }

                return isset($plan) ? $this->flightPlansService->flightLowestPrice($offer, $day, $plan['travelers']['cabin'], $plan['baggage'] ?? false) : $this->travelBookingService
                    ->demoFlightPrice($offer, $day);
            };
            foreach (range(0, 89) as $offset) {
                $date = $start->modify('+'.$offset.' days');
                $day = $date->format('Y-m-d');
                $prices = array_values(array_filter(array_map(
                    fn (array $offer): ?int => (int) $calendarPrice($offer, $day),
                    $calendarOffers
                ), static fn (?int $price): bool => $price !== null && $price > 0));
                $days[] = ['date' => $day, 'price' => $prices ? min($prices) : null];
            }
            // Keep the same cheapest-day highlighting within each original 14-day period.
            $lowestByPeriod = [];
            foreach (array_chunk($days, 14) as $period => $chunk) {
                $available = array_filter(array_column($chunk, 'price'), fn ($p) => $p !== null);
                $lowestByPeriod[$period] = $available ? min($available) : null;
            }
            $link = fn (string $date, string $first) => $this->siteContextService->url(
                '/search', [
                    'kind' => 'flight',
                    'from' => $from,
                    'to' => $to,
                    'date' => $date,
                    'start' => $first,
                    'plan' => $planToken ?? '',
                    'step' => $step ?? 0,
                ]
            );
            $pageData['fare-calendar'] = ['langEn' => $langEn ?? null];
            foreach ($days as $dayIndex => $day) {
                $dt = new \DateTimeImmutable($day['date']);
                $isLow = $day['price'] !== null
                    && $day['price'] === $lowestByPeriod[intdiv($dayIndex, 14)];
                $isCurrent = $day['date'] === $chosen;
                $pageData['day-rows11'][] = [
                    'isCurrent' => $isCurrent ?? null,
                    'isLow' => $isLow ?? null,
                    'link' => $link ?? null,
                    'day' => $day ?? null,
                    'start' => $start ?? null,
                    'langEn' => $langEn ?? null,
                    'dt' => $dt ?? null,
                    'siteContextService' => $this->siteContextService,
                ];
            }
            $pageData['fare-nav'] = ['langEn' => $langEn ?? null];
            $pageData['flight-demo-notice'] = ['searchGuests' => $searchGuests ?? null];
            foreach ($initialOffers as $flightIndex => $o) {
                $oViewIndex12 = ($oViewIndex12 ?? -1) + 1;
                $eagerPanels = $flightIndex === 0;
                $f = $this->flightInfoService->flightInfo($o, $searchDate);
                $fares = $this->flightsService->flightFares($o, $searchDate);
                foreach ($fares as $fk => &$fv) {
                    $fv['price'] = $this->flightPlansService->flightUnitPrice($o, $searchDate, $fk, $plan['travelers']['cabin']);
                }
                unset($fv);
                $bagFares = array_filter($fares, fn ($fare) => $fare['checked_bag'] > 0);
                $bagPrice = $bagFares ? min(array_column($bagFares, 'price')) : 0;
                $left = $this->travelBookingService->remainingSeats($o, $searchDate);
                $nextDays = (int) $f['departure']->setTime(0, 0)->diff($f['arrival']->setTime(0, 0))->format('%r%a');
                $pageData['o-rows12'][$oViewIndex12]['flight-card'] = [
                    'o' => $o ?? null,
                    'fares' => $fares ?? null,
                    'bagPrice' => $bagPrice ?? null,
                    'bagFares' => $bagFares ?? null,
                    'f' => $f ?? null,
                    'flightConnectionsService' => $this->flightConnectionsService,
                    'travelAccountService' => $this->travelAccountService,
                    'searchDate' => $searchDate ?? null,
                    'flightsService' => $this->flightsService,
                    'nextDays' => $nextDays ?? null,
                    'siteContextService' => $this->siteContextService,
                    'left' => $left ?? null,
                ];
                if (! empty($eagerPanels)) {
                    /* Shared fare and itinerary content; variables come from a validated flight search. */
                    $pageData['o-rows12'][$oViewIndex12]['flight-fares-panel'] = ['o' => $o ?? null];
                    foreach ($fares as $key => $fare) {
                        $pageData['o-rows12'][$oViewIndex12]['fare-rows13'][] = [
                            'key' => $key ?? null,
                            'fare' => $fare ?? null,
                            'travelBookingService' => $this->travelBookingService,
                            'left' => $left ?? null,
                            'plan' => $plan ?? null,
                            'siteContextService' => $this->siteContextService,
                            'planToken' => $planToken ?? null,
                            'step' => $step ?? null,
                            'o' => $o ?? null,
                            'flightsService' => $this->flightsService,
                            'flightMealsService' => $this->flightMealsService,
                        ];
                    }
                    $pageData['o-rows12'][$oViewIndex12]['flight-details-dialog'] = [
                        'o' => $o ?? null,
                        'flightConnectionsService' => $this->flightConnectionsService,
                        'f' => $f ?? null,
                        'flightsService' => $this->flightsService,
                    ];
                } else {
                    $pageData['o-rows12'][$oViewIndex12]['div'] = true;
                }
                $pageData['o-rows12'][$oViewIndex12]['content-2'] = true;
            }
            $pageData['flight-result-index'] = [
                'flightIndexData' => $flightIndexData ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'offers' => $offers ?? null,
            ];

            return $this->portalLayoutService->page('رحلات الطيران', $this->views->make(
                'site.travel-search.show-search.page-markup',
                ['sections' => $pageData ?? []],
            ));
        }
        $kind = (string) ($this->request->query('kind') ?? '');
        $searchDate = (string) ($this->request->query('date') ?? '');
        $searchEnd = (string) ($this->request->query('end') ?? '');
        $searchGuests = max(1, min(6, (int) ($this->request->query('guests') ?? 1)));
        $from = trim((string) ($this->request->query('from') ?? ''));
        $to = trim((string) ($this->request->query('to') ?? ''));
        $query = $this->connection->table('offers')
            ->where('active', 1);
        if ($kind !== 'flight') {
            $from = '';
        }
        if (in_array($kind, ['flight', 'hotel'], true)) {
            $query->where('kind', $kind);
        }
        if ($from !== '') {
            $query->where('city_from', 'like', '%'.$from.'%');
        }
        if ($to !== '') {
            $query->where('city_to', 'like', '%'.$to.'%');
        }
        $offers = $query->orderBy('price')
            ->get()->map(static fn (object $row): array => (array) $row)->all();
        if ($kind === 'flight') {
            if (! $this->siteContextService->validDate($searchDate)
                || $searchDate < date('Y-m-d')) {
                $searchDate = date('Y-m-d');
            }
            usort(
                $offers,
                fn ($a, $b) => $this->travelBookingService->demoFlightPrice($a, $searchDate) <=> $this
                    ->travelBookingService->demoFlightPrice($b, $searchDate)
            );
        }
        $calendarOffers = $offers;
        $resultTotal = count($offers);
        $resultPages = max(1, (int) ceil($resultTotal / 12));
        $resultPage = max(1, min($resultPages, (int) ($this->request->query('p') ?? 1)));
        $offers = array_slice($offers, ($resultPage - 1) * 12, 12);
        $pageData = [];
        $pageData['shell'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'resultTotal' => $resultTotal ?? null,
            'kind' => $kind ?? null,
            'to' => $to ?? null,
            'from' => $from ?? null,
            'siteContextService' => $this->siteContextService,
            'searchDate' => $searchDate ?? null,
            'searchEnd' => $searchEnd ?? null,
        ];
        for ($n = 1; $n <= 6; $n++) {
            $pageData['item-rows14'][] = [
                'n' => $n ?? null,
                'searchGuests' => $searchGuests ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
            ];
        }
        $pageData['btn'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        if ($kind === 'flight') {
            /** @var array $offers */
            $today = new \DateTimeImmutable('today');
            $chosen = $this->siteContextService->validDate($searchDate)
                && $searchDate >= $today->format('Y-m-d') ? $searchDate : $today->format('Y-m-d');
            $startText = (string) ($this->request->query('start') ?? '');
            $start = $this->siteContextService->validDate($startText)
                && $startText >= $today->format('Y-m-d') ? new \DateTimeImmutable($startText) : $today;
            if ($chosen < $start->format('Y-m-d')
                || $chosen > $start->modify('+89 days')->format('Y-m-d')) {
                $start = new \DateTimeImmutable($chosen);
            }
            $langEn = $this->siteContextService->currentLanguage() === 'en';
            $days = [];
            $calendarFactor = isset($plan) ? $this->flightPlansService->flightCabins()[$plan['travelers']['cabin']]['factor'] : 1;
            $calendarFareKind = ! empty($plan['baggage']) ? 'bags' : 'all';
            // These dates are already validated. Use the request's batch-loaded price rows
            // instead of rebuilding cabin arrays and date objects for every offer/day pair.
            $calendarPrice = function (array $offer, string $day) use ($calendarFactor, $calendarFareKind,
                $plan): float {
                if (! $this->flightScheduleService->isAvailable($offer, $day)) {
                    return 0;
                }
                $id = (int) $offer['id'];
                if ((isset($plan) && ($this->request->attributes->get('flight_search_fare_extras')[$id] ?? null) !== null && ($this->request->attributes->get('flight_search_dates')[$id] ?? null) !== null)) {
                    $extra = $this->request->attributes->get('flight_search_fare_extras')[$id][$calendarFareKind];
                    if ($extra === null) {
                        return 0;
                    }
                    $base = max(
                        0.01,
                        round(
                            (float) ($this->request->attributes->get('flight_search_dates')[$id][$day]['price'] ?? $offer['price']),
                            2
                        )
                    );

                    return round(($base + $extra) * $calendarFactor, 2);
                }

                return isset($plan) ? $this->flightPlansService->flightLowestPrice($offer, $day, $plan['travelers']['cabin'], $plan['baggage'] ?? false) : $this->travelBookingService
                    ->demoFlightPrice($offer, $day);
            };
            foreach (range(0, 89) as $offset) {
                $date = $start->modify('+'.$offset.' days');
                $day = $date->format('Y-m-d');
                $prices = array_map(
                    fn (array $offer): int => (int) $calendarPrice($offer, $day),
                    $calendarOffers
                );
                $days[] = ['date' => $day, 'price' => $prices ? min($prices) : null];
            }
            // Keep the same cheapest-day highlighting within each original 14-day period.
            $lowestByPeriod = [];
            foreach (array_chunk($days, 14) as $period => $chunk) {
                $available = array_filter(array_column($chunk, 'price'), fn ($p) => $p !== null);
                $lowestByPeriod[$period] = $available ? min($available) : null;
            }
            $link = fn (string $date, string $first) => $this->siteContextService->url(
                '/search', [
                    'kind' => 'flight',
                    'from' => $from,
                    'to' => $to,
                    'date' => $date,
                    'start' => $first,
                    'plan' => $planToken ?? '',
                    'step' => $step ?? 0,
                ]
            );
            $pageData['fare-calendar-2'] = ['langEn' => $langEn ?? null];
            foreach ($days as $dayIndex => $day) {
                $dt = new \DateTimeImmutable($day['date']);
                $isLow = $day['price'] !== null
                    && $day['price'] === $lowestByPeriod[intdiv($dayIndex, 14)];
                $isCurrent = $day['date'] === $chosen;
                $pageData['day-rows15'][] = [
                    'isCurrent' => $isCurrent ?? null,
                    'isLow' => $isLow ?? null,
                    'link' => $link ?? null,
                    'day' => $day ?? null,
                    'start' => $start ?? null,
                    'langEn' => $langEn ?? null,
                    'dt' => $dt ?? null,
                    'siteContextService' => $this->siteContextService,
                ];
            }
            $pageData['fare-nav-2'] = ['langEn' => $langEn ?? null];
        }
        $pageData['list'] = true;
        foreach ($offers as $o) {
            $pageData['o-rows16'][] = [
                'o' => $o ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'travelBookingService' => $this->travelBookingService,
                'searchDate' => $searchDate ?? null,
                'siteContextService' => $this->siteContextService,
                'searchEnd' => $searchEnd ?? null,
                'searchGuests' => $searchGuests ?? null,
            ];
        }
        $pageData['empty'] = [
            'offers' => $offers ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'travelBookingService' => $this->travelBookingService,
            'input' => $this->request,
            'resultPage' => $resultPage ?? null,
            'resultPages' => $resultPages ?? null,
            'kind' => $kind ?? null,
            'from' => $from ?? null,
            'to' => $to ?? null,
            'searchDate' => $searchDate ?? null,
            'searchEnd' => $searchEnd ?? null,
            'searchGuests' => $searchGuests ?? null,
        ];

        return $this->portalLayoutService->page(
            $this->bookingLifecycleService->text('travel.search_results'),
            $this->views->make(
                'site.travel-search.show-search.page-markup',
                ['sections' => $pageData ?? []],
            )
        );
    }
}
