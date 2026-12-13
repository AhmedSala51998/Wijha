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
final class HotelsPagesService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly HotelEnhancementsService $hotelEnhancementsService,
        private readonly HotelsReadyService $hotelsReadyService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly TravelAccountService $travelAccountService,
        private readonly TravelHotelsService $travelHotelsService,
        private readonly PhoneNumberService $phoneNumberService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminHotelToken(): string
    {
        return $this->views->make(
            'admin.hotels-pages.admin-hotel-token.input',
            ['siteContextService' => $this->siteContextService]
        )->render();
    }

    public function hotelCard(array $o, ?array $stay = null, array $filters = []): string
    {
        $p = $this->hotelsService->hotelProperty((int) $o['id']);
        foreach ((array) ($filters['amenity'] ?? []) as $amenity) {
            if (! in_array(
                $amenity,
                array_map('trim', explode(',', $p['amenities'] ?? '')),
                true
            )) {
                return '';
            }
        }

        $q = $this->connection->table('hotel_rooms')
            ->where('offer_id', $o['id'])
            ->where('active', 1)
            ->orderByRaw('price')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $eligible = [];
        foreach ($q->all() as $r) {
            $details = $this->hotelEnhancementsService->hotelDetails($r);
            $meal = $details['meal_plan'] ?? ($r['breakfast'] ? 'breakfast' : 'room_only');
            if (! empty($filters['meal_plan']) && $filters['meal_plan'] !== $meal) {
                continue;
            }
            if (! empty($filters['free_cancel'])
                && (! $r['refundable'] || ! isset($details['cancel_days']) || ! $stay
                    || (new \DateTimeImmutable($stay['date']))->modify('-'.(int) $details['cancel_days'].
                        ' days')->format('Y-m-d') < date('Y-m-d'))) {
                continue;
            }
            if (! empty($filters['breakfast']) && ! $r['breakfast']
                || ! empty($filters['refundable']) && ! $r['refundable']) {
                continue;
            }
            if ($stay) {
                try {
                    $quote = $this->hotelsService->hotelQuote($r, $stay);
                    if ($quote['available']) {
                        $eligible[] = ['room' => $r, 'quote' => $quote];
                    }
                } catch (\DomainException $e) {
                }
            } else {
                $eligible[] = ['room' => $r, 'quote' => ['total' => (float) $r['price']]];
            }
        }
        if (! $eligible) {
            return '';
        }
        usort(
            $eligible,
            fn ($a, $b) => $a['quote']['total'] <=> $b['quote']['total']
        );
        $best = $eligible[0];
        if (is_numeric($filters['max_total'] ?? '')
            && (float) $filters['max_total'] > 0
            && $best['quote']['total'] > (float) $filters['max_total']) {
            return '';
        }
        $p = $this->hotelEnhancementsService->hotelPublicProperty($p);
        $pd = $this->hotelEnhancementsService->hotelDetails($p);
        if ($this->siteContextService->currentLanguage() === 'en'
            && ! empty($pd['title_en'])) {
            $o['title'] = $pd['title_en'];
        }
        $best['room'] = $this->hotelEnhancementsService->hotelPublicRoom($best['room']);
        $hotelCardPricesValues = $this->request->attributes->get('hotel_card_prices', []);
        $hotelCardPricesValues[$o['id']] = $best['quote']['total'];
        $this->request->attributes->set('hotel_card_prices', $hotelCardPricesValues);
        $params = ['id' => $o['id']];
        if ($stay) {
            $params += $this->hotelsService->hotelQueryStay($stay);
        }
        $viewData = [];
        $viewData['hotel-card'] = [
            'siteContextService' => $this->siteContextService,
            'params' => $params ?? null,
            'o' => $o ?? null,
            'p' => $p ?? null,
        ];
        foreach (array_slice(
            array_filter(array_map('trim', explode(',', $p['amenities'] ?? ''))),
            0,
            5
        ) as $tag) {
            $viewData['tag-rows1'][] = ['tag' => $tag ?? null];
        }
        $viewData['hotel-card-price'] = [
            'best' => $best ?? null,
            'siteContextService' => $this->siteContextService,
            'stay' => $stay ?? null,
            'travelBookingService' => $this->travelBookingService,
            'params' => $params ?? null,
        ];

        return $this->views->make(
            'site.hotels-pages.hotel-card.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function hotelCheckoutPage(array $o): Response
    {
        $this->travelBookingService->requireUser();
        $room = $this->hotelsService->hotelRoom(
            $this->siteContextService->queryId('hotel_rooms', 'room_id')
        );
        if (! $room || (int) $room['offer_id'] !== (int) $o['id']) {
            $this->travelBookingService->redirect(
                $this->siteContextService->url(
                    '/offer',
                    array_merge(
                        ['id' => $o['id']],
                        $this->hotelsService->hotelQueryStay($this->hotelsService->hotelStay($this->request->query()))
                    )
                )
            );
        }
        $stay = $this->hotelsService->hotelStay($this->request->query());
        $quote = $this->hotelsService->hotelQuote($room, $stay);
        if (! $quote['available']) {
            throw new \DomainException('الغرف المطلوبة لم تعد متاحة لهذه الإقامة.');
        }
        $error = $this->siteContextService->takeFlash();
        $token = bin2hex(random_bytes(16));
        $tokens = array_filter(
            $this->session->get('portal.hotel_tokens', []),
            static fn ($expiry): bool => $expiry >= time(),
        );
        if (count($tokens) >= 20) {
            array_shift($tokens);
        }
        $tokens[$token] = time() + 7200;
        $this->session->put('portal.hotel_tokens', $tokens);
        $pageData = [];
        $pageData['shell'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'adminHotelToken' => $this->adminHotelToken(...),
            'token' => $token ?? null,
            'o' => $o ?? null,
            'room' => $room ?? null,
            'phoneCountries' => $this->phoneNumberService->countries(),
        ];
        foreach ($this->hotelsService->hotelQueryStay($stay) as $key => $value) {
            $valueViewIndex1 = ($valueViewIndex1 ?? -1) + 1;
            if (is_array($value)) {
                foreach ($value as $v) {
                    $pageData['value-rows1'][$valueViewIndex1]['v-rows2'][] = ['key' => $key ?? null, 'v' => $v
                        ?? null];
                }
            } else {
                $pageData['value-rows1'][$valueViewIndex1]['input-2'] = ['key' => $key ?? null, 'value' => $value ?? null];
            }
        }
        $pageData['error'] = [
            'error' => $error ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
        ];
        foreach ([
            'contact_name' => ['الاسم الكامل', 'Full name'],
            'contact_email' => ['البريد الإلكتروني', 'Email address'],
            'contact_phone' => ['الجوال', 'Phone number'],
        ] as $key => $label) {
            $pageData['label-rows3'][] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'isEnglish' => $this->siteContextService->currentLanguage() === 'en',
                'phoneCountries' => $this->phoneNumberService->countries(),
                'label' => $label ?? null,
                'key' => $key ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $pageData['hotel-checkout-section-heading'] = ['bookingLifecycleService' => $this
            ->bookingLifecycleService];
        for ($i = 0; $i < $stay['adults'] + $stay['children']; $i++) {
            $pageData['item-rows4'][] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'i' => $i ?? null,
                'stay' => $stay ?? null,
            ];
        }
        $pageData['checkline'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'hotelsService' => $this->hotelsService,
            'room' => $room ?? null,
            'stay' => $stay ?? null,
            'quote' => $quote ?? null,
        ];

        return $this->portalLayoutService->page('حجز الإقامة', $this->views->make(
            'site.hotels-pages.hotel-checkout-page.page-markup',
            ['sections' => $pageData ?? []],
        ));
    }

    public function hotelCreateBooking(array $o): never
    {
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/');
        }
        $u = $this->travelBookingService->requireUser();
        $this->portalLayoutService->checkCsrf();
        $token = (string) ($this->request->post('hotel_token') ?? '');
        if (($this->session->get('portal.hotel_tokens')[$token] ?? 0) < time()) {
            throw new \DomainException('انتهت صفحة الحجز أو تم إرسالها من قبل. أعد فتح بيانات الحجز.');
        }
        $stay = $this->hotelsService->hotelStay($this->request->post());
        $room = $this->hotelsService->hotelRoom((int) ($this->request->post('room_id') ?? 0));
        if (! $room || (int) $room['offer_id'] !== (int) $o['id']) {
            throw new \DomainException('الغرفة غير صحيحة.');
        }
        $name = trim((string) ($this->request->post('contact_name') ?? ''));
        $email = trim((string) ($this->request->post('contact_email') ?? ''));
        $phoneCountry = strtoupper(trim((string) ($this->request->post('contact_phone_country') ?? 'SA')));
        $phoneLocal = trim((string) ($this->request->post('contact_phone_local') ?? ''));
        $phone = $this->phoneNumberService->normalize($phoneCountry, $phoneLocal);
        $names = $this->request->post('passenger_name') ?? [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190
            || $phone === null
            || ! is_array($names)
            || count($names) !== $stay['adults'] + $stay['children']
            || empty($this->request->post('accept_policy'))) {
            throw new \DomainException('أكمل بيانات التواصل والضيوف والموافقة على السياسة.');
        }
        foreach ($names as $guest) {
            if (! is_string($guest) || mb_strlen(trim($guest)) < 2
                || mb_strlen($guest) > 150) {
                throw new \DomainException('راجع أسماء جميع الضيوف.');
            }
        }
        $connection = $this->connection;
        $connection->beginTransaction();
        try {

            $q = $connection->table('offers')
                ->select('id')
                ->where('id', $o['id'])
                ->where('active', 1)
                ->where('kind', 'hotel')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('الفندق لم يعد متاحًا.');
            }

            $q = $connection->table('hotel_rooms')
                ->where('id', $room['id'])
                ->where('active', 1)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $locked = $q->first(null, false);
            if (! $locked) {
                throw new \DomainException('الغرفة لم تعد متاحة.');
            }
            $room = array_merge($room, $locked);
            $quote = $this->hotelsService->hotelQuote($room, $stay);
            if (! $quote['available']) {
                throw new \DomainException('الغرف المتبقية لا تكفي لكل ليالي الإقامة.');
            }
            $snapshot = $this->hotelsService->hotelSnapshot($room, $stay, $quote);
            $ref = 'WJ-'.strtoupper(bin2hex(random_bytes(5)));
            $id = (int) $connection->table('bookings')
                ->insertGetId([
                    'reference_code' => $ref,
                    'user_id' => $u['id'],
                    'offer_id' => $o['id'],
                    'contact_name' => $name,
                    'contact_email' => $email,
                    'contact_phone' => $phone,
                    'travel_date' => $stay['date'],
                    'end_date' => $stay['end'],
                    'guests' => $stay['adults'] + $stay['children'],
                    'total' => $quote['total'],
                    'flight_details' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            $connection->table('hotel_reservations')
                ->insert([
                    'booking_id' => $id,
                    'room_id' => $room['id'],
                    'rooms' => $stay['rooms'],
                    'adults' => $stay['adults'],
                    'children' => $stay['children'],
                    'child_ages' => json_encode($stay['child_ages']),
                    'stay_type' => $stay['stay_type'],
                ]);

            foreach ($names as $guest) {
                $q = $connection->table('passengers')
                    ->insert([
                        'booking_id' => $id,
                        'full_name' => trim($guest),
                    ]);
            }
            $connection->table('payments')
                ->insert([
                    'booking_id' => $id,
                    'amount' => $quote['total'],
                ]);
            $this->bookingLifecycleService->registerBookingHold($id);
            $connection->commit();
            $hotelTokensValues = $this->session->get('portal.hotel_tokens', []);
            unset($hotelTokensValues[$token]);
            $this->session->put('portal.hotel_tokens', $hotelTokensValues);
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $connection->rollBack();
            throw $e;
        }
        $this->travelBookingService->redirect(
            $this->siteContextService->url('/payment', ['ref' => $ref])
        );
    }

    public function hotelDetailPage(array $o): Response
    {
        $p = $this->hotelEnhancementsService->hotelPublicProperty($this->hotelsService->hotelProperty((int) $o['id']));
        $pd = $this->hotelEnhancementsService->hotelDetails($p);
        if ($this->siteContextService->currentLanguage() === 'en'
            && ! empty($pd['title_en'])) {
            $o['title'] = $pd['title_en'];
        }
        $input = $this->request->query();
        if (empty($input['date'])) {
            $input['date'] = date('Y-m-d');
        }
        if (empty($input['end'])) {
            $input['end'] = date('Y-m-d', strtotime('+1 day'));
        }
        $stay = null;
        $error = '';
        try {
            $stay = $this->hotelsService->hotelStay($input);
        } catch (\DomainException $e) {
            $error = $e->getMessage();
        }
        $photos = array_values(
            array_unique(
                array_filter(
                    [$o['image_url'], ...array_filter(explode("\n", $p['photos'] ?? ''))]
                )
            )
        );
        $pageData = [];
        $pageData['shell'] = ['o' => $o ?? null, 'p' => $p ?? null, 'photos' => $photos ?? null];
        foreach (array_slice($photos, 0, 5) as $photo) {
            $pageData['photo-rows1'][] = ['photo' => $photo ?? null, 'o' => $o ?? null];
        }
        $pageData['hotel-detail-actions'] = [
            'travelAccountService' => $this->travelAccountService,
            'o' => $o ?? null,
            'travelHotelsService' => $this->travelHotelsService,
            'stay' => $stay ?? null,
            'siteContextService' => $this->siteContextService,
            'hotelsService' => $this->hotelsService,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'hotelLocationPanel' => $this->hotelLocationPanel(...),
            'p' => $p ?? null,
        ];
        foreach (array_filter(explode(',', $p['amenities'] ?? '')) as $tag) {
            $pageData['tag-rows2'][] = ['tag' => $tag ?? null];
        }
        $pageData['box'] = [
            'p' => $p ?? null,
            'siteContextService' => $this->siteContextService,
            'o' => $o ?? null,
            'hotelsService' => $this->hotelsService,
            'input' => $input ?? null,
            'error' => $error ?? null,
            'stay' => $stay ?? null,
        ];

        $q = $this->connection->table('hotel_rooms')
            ->where('offer_id', $o['id'])
            ->where('active', 1)
            ->orderByRaw('price')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $available = false;
        if ($stay) {
            foreach ($q->all() as $r) {
                try {
                    $quote = $this->hotelsService->hotelQuote($r, $stay);
                    if (! $quote['available']) {
                        continue;
                    }
                } catch (\DomainException $e) {
                    continue;
                }
                $r = $this->hotelEnhancementsService->hotelPublicRoom($r);
                $available = true;
                $pageData['r-rows3'][] = [
                    'r' => $r ?? null,
                    'stay' => $stay ?? null,
                    'quote' => $quote ?? null,
                    'hotelEnhancementsService' => $this->hotelEnhancementsService,
                    'travelBookingService' => $this->travelBookingService,
                    'siteContextService' => $this->siteContextService,
                    'hotelsService' => $this->hotelsService,
                    'o' => $o ?? null,
                ];
            }
        }
        $pageData['empty'] = ['available' => $available ?? null];

        return $this->portalLayoutService->page($o['title'], $this->views->make(
            'site.hotels-pages.hotel-detail-page.page-markup',
            ['sections' => $pageData ?? []],
        ));
    }

    public function searchPage(): Response|false
    {
        if (($this->request->query('kind') ?? '') !== 'hotel') {
            return false;
        }
        if ($unavailable = $this->hotelUnavailableResponse()) {
            return $unavailable;
        }

        return $this->hotelSearchPage();
    }

    public function offerPage(): Response|false
    {
        $offer = $this->travelBookingService->offerFromUrl(
            (string) ($this->request->query('slug') ?? ''),
            $this->siteContextService->queryId('offers', 'id'),
        );
        if (! $offer || $offer['kind'] !== 'hotel') {
            return false;
        }
        if ($unavailable = $this->hotelUnavailableResponse()) {
            return $unavailable;
        }

        return $this->hotelDetailPage($offer);
    }

    public function checkoutPage(): Response|false
    {
        $offer = $this->travelBookingService->offerFromUrl(
            (string) ($this->request->query('slug') ?? ''),
            $this->siteContextService->queryId('offers', 'id'),
        );
        if (! $offer || $offer['kind'] !== 'hotel') {
            return false;
        }
        if ($unavailable = $this->hotelUnavailableResponse()) {
            return $unavailable;
        }

        return $this->hotelCheckoutPage($offer);
    }

    public function createBooking(): Response|false
    {
        $offer = $this->travelBookingService->offer((int) ($this->request->post('offer_id') ?? 0));
        if (! $offer || $offer['kind'] !== 'hotel') {
            return false;
        }
        if ($unavailable = $this->hotelUnavailableResponse()) {
            return $unavailable;
        }

        return $this->hotelCreateBooking($offer);
    }

    private function hotelUnavailableResponse(): ?Response
    {
        if ($this->hotelsReadyService->hotelsReady()) {
            return null;
        }

        $this->response->setStatusCode(503);

        return $this->portalLayoutService->page(
            'تحديث الفنادق',
            $this->views->make('site.hotels-pages.hotel-dispatch.shell')
        );
    }

    public function hotelLocationPanel(array $offer, array $property): string
    {
        $details = $this->hotelEnhancementsService->hotelDetails($property);
        $latitude = trim((string) ($details['latitude'] ?? ''));
        $longitude = trim((string) ($details['longitude'] ?? ''));
        $hasCoordinates = is_numeric($latitude) && is_numeric($longitude)
            && abs((float) $latitude) <= 90
            && abs((float) $longitude) <= 180;
        $name = (string) $offer['title'];
        $city = trim((string) ($offer['city_to'] ?? ''));
        $address = trim(
            implode(
                ' · ',
                array_filter(
                    [
                        trim((string) ($property['address'] ?? '')),
                        $city,
                        trim((string) ($property['country'] ?? '')),
                    ]
                )
            )
        );
        $destination = $hasCoordinates ? $latitude.','.$longitude : ($address ?: $name);
        $directions = 'https://www.google.com/maps/dir/?api=1&destination='
            .rawurlencode($destination);
        $viewData = [];
        $viewData['hotel-location-panel'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'address' => $address ?? null,
            'city' => $city ?? null,
            'hasCoordinates' => $hasCoordinates ?? null,
            'directions' => $directions ?? null,
        ];
        if ($hasCoordinates) {
            $data = json_encode(
                [
                    'lat' => (float) $latitude,
                    'lng' => (float) $longitude,
                    'name' => $name,
                    'address' => $address,
                    'directions' => $directions,
                ],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
            );
            $viewData['hotel-detail-map'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'data' => $data ?? null,
            ];
        } else {
            $viewData['hotel-location-map-fallback'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'city' => $city ?? null,
            ];
        }

        return $this->views->make(
            'site.hotels-pages.hotel-location-panel.content',
            ['bodySections' => $viewData ?? []]
        )->render();
    }

    public function hotelSearchPage(): Response
    {
        $input = $this->request->query();
        $error = '';
        $stay = null;
        if (empty($input['date'])) {
            $input['date'] = date('Y-m-d');
        }
        if (empty($input['end'])) {
            $input['end'] = date('Y-m-d', strtotime('+1 day'));
        }
        try {
            $stay = $this->hotelsService->hotelStay($input);
        } catch (\DomainException $e) {
            $error = $e->getMessage();
        }
        $where = ["o.kind='hotel'", 'o.active=1'];
        $args = [];
        $city = trim((string) ($input['to'] ?? ''));
        $cityId = (string) ($input['city_id'] ?? '');
        if ($cityId !== '' && ctype_digit($cityId)) {
            $cities = json_decode(file_get_contents(public_path('assets/hotel-cities.json')), true);
            $chosen = null;
            foreach ($cities as $c) {
                if ($c['id'] === $cityId) {
                    $chosen = $c;
                    break;
                }
            }
            if ($chosen) {
                $names = array_unique([$chosen['name'], $chosen['ascii'], ...$chosen['ar']]);
                $where[] = "(p.city_id=? OR ((p.city_id IS NULL OR p.city_id='') AND o.city_to IN ("
                    .implode(',', array_fill(0, count($names), '?'))
                    .')))';
                array_push($args, $cityId, ...$names);
            } else {
                $where[] = '(o.city_to LIKE ? OR o.city_to_en LIKE ?)';
                $args[] = '%'.$city.'%';
                $args[] = '%'.$city.'%';
            }
        } elseif ($city !== '') {
            $where[] = '(o.city_to LIKE ? OR o.city_to_en LIKE ?)';
            $args[] = '%'.$city.'%';
            $args[] = '%'.$city.'%';
        }
        $stars = (int) ($input['stars'] ?? 0);
        if ($stars >= 1 && $stars <= 5) {
            $where[] = 'p.stars=?';
            $args[] = $stars;
        }
        $keyword = trim(substr((string) ($input['hotel_name'] ?? ''), 0, 150));
        if ($keyword !== '') {
            $where[] = "(o.title LIKE ? OR o.title_en LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(p.details,'\$.title_en')) LIKE ?)";
            $args[] = '%'.$keyword.'%';
            $args[] = '%'.$keyword.'%';
            $args[] = '%'.$keyword.'%';
        }
        $q = $this->connection->table('offers as o')
            ->select('o.*')
            ->leftJoin('hotel_properties as p',
                'p.offer_id', '=', 'o.id')
            ->whereRaw(implode(' AND ', $where), $args)
            ->orderBy('o.price')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $cards = [];
        if ($stay) {
            foreach ($q->all() as $o) {
                $card = $this->hotelCard($o, $stay, $input);
                if ($card !== '') {
                    $cards[] = [
                        'offer_id' => $o['id'],
                        'html' => $card,
                        'price' => $this->request->attributes->get('hotel_card_prices')[$o['id']],
                    ];
                }
            }
        }
        usort(
            $cards,
            fn ($a, $b) => (($input['sort'] ?? '') === 'price_desc' ? -1 : 1) * ($a['price'] <=> $b['price'])
        );
        $mapHtml = $this->travelHotelsService->hotelResultsMap($cards, $input);
        $pages = max(1, (int) ceil(count($cards) / 12));
        $current = max(1, min($pages, (int) ($input['p'] ?? 1)));
        $pageData = [];
        $pageData['shell'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'hotelsService' => $this->hotelsService,
            'input' => $input ?? null,
            'error' => $error ?? null,
        ];
        foreach ([
            'to',
            'city_id',
            'date',
            'end',
            'rooms',
            'adults',
            'children',
            'stay_type',
        ] as $key) {
            $pageData['key-rows1'][] = ['input' => $input ?? null, 'key' => $key ?? null];
        }
        foreach (['child_ages', 'room_adults', 'room_children'] as $key) {
            $keyViewIndex2 = ($keyViewIndex2 ?? -1) + 1;
            foreach ((array) ($input[$key] ?? []) as $i => $value) {
                $pageData['key-rows2'][$keyViewIndex2]['value-rows3'][] = ['key' => $key ?? null, 'i' => $i ??
                    null, 'value' => $value ?? null];
            }
        }
        $pageData['hotel-filter-heading'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'cards' => $cards ?? null,
        ];
        for ($n = 1; $n <= 5; $n++) {
            $pageData['item-rows4'][] = [
                'n' => $n ?? null,
                'stars' => $stars ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
            ];
        }
        $pageData['hotel-filter-group'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'input' => $input ?? null,
            'hotelEnhancementsService' => $this->hotelEnhancementsService,
        ];
        $amenities = [];
        foreach ($this->connection->table('hotel_properties')
            ->select('amenities')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $row) {
            foreach (array_filter(array_map('trim', explode(',', $row['amenities'] ?? ''))) as $tag) {
                $amenities[$tag] = true;
            }
        }
        foreach (array_keys($amenities) as $tag) {
            $pageData['tag-rows5'][] = ['tag' => $tag ?? null, 'input' => $input ?? null];
        }
        $pageData['hotel-filter-actions'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'cards' => $cards ?? null,
        ];
        foreach (array_slice($cards, ($current - 1) * 12, 12) as $card) {
            $pageData['card-rows6'][] = ['value' => $card['html']];
        }
        $pageData['empty'] = [
            'cards' => $cards ?? null,
            'error' => $error ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'travelBookingService' => $this->travelBookingService,
            'current' => $current ?? null,
            'pages' => $pages ?? null,
            'input' => $input ?? null,
        ];

        return $this->portalLayoutService->page('الفنادق', $this->views->make(
            'site.hotels-pages.hotel-search-page.page-markup',
            [
                'sections' => $pageData ?? [],
                'map' => $mapHtml,
            ]
        ));
    }
}
