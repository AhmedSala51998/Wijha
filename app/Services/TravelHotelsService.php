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
final class TravelHotelsService
{
    public function __construct(
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly HotelEnhancementsService $hotelEnhancementsService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly PhoneNumberService $phoneNumberService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function hotelResultsMap(array $cards, array $input): string
    {
        $points = [];
        foreach ($cards as $card) {
            $oid = (int) $card['offer_id'];
            $o = $this->travelBookingService->offer($oid);
            $p = $this->hotelEnhancementsService->hotelDetails($this->hotelsService->hotelProperty($oid));
            if (! isset($p['latitude'], $p['longitude']) || $p['latitude'] === ''
                || $p['longitude'] === '') {
                continue;
            }
            $lat = (float) $p['latitude'];
            $lng = (float) $p['longitude'];
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                continue;
            }
            $params = $input;
            unset($params['p'], $params['page']);
            $params['id'] = $oid;
            $points[] = [
                'lat' => $lat,
                'lng' => $lng,
                'name' => $o['title'],
                'price' => $this->travelBookingService->money($card['price']),
                'url' => $this->siteContextService->url('/offer', $params),
            ];
        }
        if (! $points) {
            return '';
        }

        return $this->views->make(
            'site.travel-hotels.hotel-results-map.box',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'points' => $points ?? null,
            ]
        )->render();
    }

    public function hotelReview(): Response
    {
        $u = $this->travelBookingService->requireUser();
        $id = (int) ($this->request->post('id') ?? 0)
            ?: $this->siteContextService->queryId('bookings', 'id');
        $b = $this->travelBookingService->ownedBooking($id);
        if (! $b || $b['kind'] !== 'hotel' || ! in_array($b['status'], ['paid', 'paid_demo'], true)
            || $b['end_date'] >= date('Y-m-d')) {
            throw new \DomainException('التقييم متاح بعد انتهاء إقامة مكتملة فقط.');
        }
        if ($this->request->method() === 'POST') {
            $this->portalLayoutService->checkCsrf();
            $rating = filter_var($this->request->post('rating') ?? '', FILTER_VALIDATE_INT);
            $text = trim((string) ($this->request->post('review') ?? ''));
            if ($rating === false || $rating < 1 || $rating > 5
                || mb_strlen($text) < 10
                || mb_strlen($text) > 2000) {
                throw new \DomainException('راجع التقييم والنص.');
            }
            $this->connection->table('hotel_reviews')
                ->upsert([
                    'booking_id' => $id,
                    'user_id' => $u['id'],
                    'offer_id' => $b['offer_id'],
                    'rating' => $rating,
                    'review_text' => $text,
                ], ['booking_id'], [
                    'rating',
                    'review_text',
                    'status' => 'pending',
                ]);
            $this->siteContextService->flash('تم إرسال التقييم للمراجعة.');
            $this->travelBookingService->redirect('/confirmation?id='.$id);
        }

        return $this->portalLayoutService->page(
            $this->bookingLifecycleService->text('travel.review_stay'),
            $this->views->make(
                'site.travel-hotels.hotel-review-dispatch.shell',
                [
                    'b' => $b ?? null,
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'id' => $id ?? null,
                ]
            )
        );
    }

    public function hotelReviewSummary(int $oid): string
    {

        $q = $this->connection->table('hotel_reviews')
            ->selectRaw('AVG(rating) average,COUNT(*) total')
            ->where('offer_id', $oid)
            ->where('status', 'published')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $stats = $q->first(null, false);
        if (! $stats['total']) {
            return $this->views->make(
                'site.travel-hotels.hotel-review-summary.content',
                ['bookingLifecycleService' => $this->bookingLifecycleService]
            )->render();
        }

        return $this->views->make(
            'site.travel-hotels.hotel-review-summary.strong',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'stats' => $stats ?? null,
            ]
        )->render();
    }

    public function hotelReviewsHtml(int $id): string
    {
        $viewData = [];
        $viewData['hotel-review-summary'] = ['value' => $this->hotelReviewSummary($id)];

        $q = $this->connection->table('hotel_reviews as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->select('r.rating', 'r.review_text', 'r.created_at', 'u.name')
            ->where('r.offer_id', $id)
            ->where('r.status', 'published')
            ->orderByRaw('r.id DESC')
            ->limit(20)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        foreach ($q->all() as $review) {
            $viewData['review-rows1'][] = ['review' => $review ?? null];
        }

        return $this->views->make(
            'site.travel-hotels.hotel-reviews-html.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function mixedHotel(): Response
    {
        $u = $this->travelBookingService->requireUser();
        $o = $this->request->method() === 'POST'
            ? $this->travelBookingService->offer((int) ($this->request->post('offer_id') ?? 0))
            : $this->travelBookingService->offerFromUrl(
                (string) ($this->request->query('slug') ?? ''),
                $this->siteContextService->queryId('offers', 'id'),
            );
        $oid = (int) ($o['id'] ?? 0);
        if (! $o || $o['kind'] !== 'hotel') {
            throw new \DomainException('الفندق غير متاح.');
        }
        $input = $this->request->method() === 'POST' ? $this->request->post() : $this->request->query();
        $stay = $this->hotelsService->hotelStay($input);

        $q = $this->connection->table('hotel_rooms')
            ->select('id', 'name', 'name_en', 'max_adults', 'max_children')
            ->where('offer_id', $oid)
            ->where('active', 1)
            ->orderByRaw('price')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rooms = $q->all();
        $types = $input['room_types'] ?? array_fill(0, $stay['rooms'], $rooms[0]['id'] ?? 0);
        if ($this->request->method() === 'POST') {
            $this->portalLayoutService->checkCsrf();
            $token = (string) ($this->request->post('mixed_token') ?? '');
            if (($this->session->get('portal.mixed_tokens')[$token] ?? 0) < time()) {
                throw new \DomainException('انتهت صفحة الحجز. أعد فتحها.');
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
                || count($names) !== $stay['adults'] + $stay['children']
                || empty($this->request->post('accept_policy'))) {
                throw new \DomainException('أكمل أسماء الضيوف والتواصل والموافقة.');
            }
            foreach ($names as $guest) {
                if (! is_string($guest) || mb_strlen(trim($guest)) < 2
                    || mb_strlen($guest) > 150) {
                    throw new \DomainException('راجع أسماء الضيوف.');
                }
            }
            $connection = $this->connection;
            $connection->beginTransaction();
            try {

                $q = $connection->table('offers')
                    ->select('id')
                    ->where('id', $oid)
                    ->where('active', 1)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                if (! (array_values($q->first(null, []))[0] ?? false)) {
                    throw new \DomainException('الفندق غير متاح.');
                }
                $locks = array_unique(array_map('intval', $types));
                sort($locks, SORT_NUMERIC);
                foreach ($locks as $rid) {

                    $q = $connection->table('hotel_rooms')
                        ->select('id')
                        ->where('id', $rid)
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                }
                $snapshot = $this->mixedHotelQuote($oid, $stay, $types);
                $ref = 'WJ-'.strtoupper(bin2hex(random_bytes(5)));
                $id = (int) $connection->table('bookings')
                    ->insertGetId([
                        'reference_code' => $ref,
                        'user_id' => $u['id'],
                        'offer_id' => $oid,
                        'contact_name' => $name,
                        'contact_email' => $email,
                        'contact_phone' => $phone,
                        'travel_date' => $stay['date'],
                        'end_date' => $stay['end'],
                        'guests' => $stay['adults'] + $stay['children'],
                        'total' => $snapshot['total'],
                        'flight_details' => json_encode($snapshot, JSON_UNESCAPED_UNICODE |
                            JSON_THROW_ON_ERROR),
                    ]);
                foreach ($snapshot['hotel_rooms'] as $hotel) {
                    $connection->table('hotel_reservation_rooms')
                        ->insert([
                            'booking_id' => $id,
                            'room_id' => $hotel['room_id'],
                            'rooms' => $hotel['stay']['rooms'],
                        ]);
                }
                $hotel = $snapshot['hotel_rooms'][0];
                $part = $hotel['stay'];
                $connection->table('hotel_reservations')
                    ->insert([
                        'booking_id' => $id,
                        'room_id' => $hotel['room_id'],
                        'rooms' => $part['rooms'],
                        'adults' => $part['adults'],
                        'children' => $part['children'],
                        'child_ages' => json_encode($part['child_ages']),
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
                        'amount' => $snapshot['total'],
                    ]);
                $this->bookingLifecycleService->registerBookingHold($id);
                $connection->commit();
                $mixedTokensValues = $this->session->get('portal.mixed_tokens', []);
                unset($mixedTokensValues[$token]);
                $this->session->put('portal.mixed_tokens', $mixedTokensValues);
                $this->travelBookingService->redirect('/payment?id='.$id);
            } catch (\Throwable $e) {
                if ($e instanceof HttpResponseException) {
                    throw $e;
                }
                if ($connection->transactionLevel()) {
                    $connection->rollBack();
                }
                throw $e;
            }
        }
        $quote = $this->mixedHotelQuote($oid, $stay, $types);
        $token = bin2hex(random_bytes(16));
        $tokens = array_filter(
            $this->session->get('portal.mixed_tokens', []),
            static fn ($expiry): bool => $expiry > time(),
        );
        if (count($tokens) >= 20) {
            array_shift($tokens);
        }
        $tokens[$token] = time() + 7200;
        $this->session->put('portal.mixed_tokens', $tokens);
        $hotelSummaries = [];
        foreach ($quote['hotel_rooms'] as $hotel) {
            $hotelSummaries[] = $hotel;
        }
        $viewData = [
            'page' => [
                'o' => $o,
                'oid' => $oid,
                'token' => $token,
                'stay' => $stay,
                'stayInputs' => $this->hotelsService->hotelQueryStay($stay),
                'rooms' => $rooms,
                'types' => $types,
                'quote' => $quote,
                'hotelSummaries' => $hotelSummaries,
                'contact' => $u,
                'guestCount' => $stay['adults'] + $stay['children'],
                'isEnglish' => $this->siteContextService->currentLanguage() === 'en',
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'travelBookingService' => $this->travelBookingService,
                'phoneCountries' => $this->phoneNumberService->countries(),
            ],
        ];

        return $this->portalLayoutService->page($this->bookingLifecycleService->text('travel.mixed_rooms'), $this
            ->views->make(
                'site.travel-hotels.mixed-hotel-dispatch.html',
                ['sections' => $viewData ?? []],
            ));
    }

    public function mixedHotelQuote(
        int $offerId,
        array $stay,
        array $types,
        ?int $exclude = null,
    ): array {
        if (count($types) !== $stay['rooms']) {
            throw new \DomainException('اختر نوع كل غرفة.');
        }
        $groups = [];
        $ageOffset = 0;
        foreach ($types as $i => $rid) {
            $rid = (int) $rid;
            $room = $this->hotelsService->hotelRoom($rid);
            if (! $room || (int) $room['offer_id'] !== $offerId || ! $room['active']) {
                throw new \DomainException('نوع غرفة غير متاح لهذا الفندق.');
            }
            if (! isset($groups[$rid])) {
                $part = $stay;
                $part['rooms'] = 0;
                $part['adults'] = 0;
                $part['children'] = 0;
                $part['child_ages'] = [];
                $part['room_adults'] = [];
                $part['room_children'] = [];
                $groups[$rid] = ['room' => $room, 'stay' => $part];
            }
            $adults = $stay['room_adults'][$i];
            $children = $stay['room_children'][$i];
            $g = &$groups[$rid]['stay'];
            $g['rooms']++;
            $g['adults'] += $adults;
            $g['children'] += $children;
            $g['room_adults'][] = $adults;
            $g['room_children'][] = $children;
            $g['child_ages'] = array_merge(
                $g['child_ages'],
                array_slice($stay['child_ages'], $ageOffset, $children)
            );
            $ageOffset += $children;
            unset($g);
        }
        $details = $this->hotelEnhancementsService->hotelDetails($this->hotelsService->hotelProperty($offerId));
        $total = 0;
        $snapshots = [];
        $first = true;
        foreach ($groups as $g) {
            $q = $this->hotelsService->hotelQuote($g['room'], $g['stay'], $exclude);
            if (! $q['available']) {
                throw new \DomainException('نوع غرفة مختار غير متاح لكل الليالي.');
            }
            // Property fees apply once per booking, not once per room type.
            if (! $first) {
                $q['service_fee'] = 0;
                $q['cleaning_fee'] = 0;
                $base = $q['subtotal'] + $q['child_total'];
                $rate = $q['tax_rate'];
                $q['tax'] = round(
                    $q['tax_included'] ? $base * $rate / (100 + $rate) : $base * $rate / 100,
                    2
                );
                $q['total'] = round($base + ($q['tax_included'] ? 0 : $q['tax']), 2);
            }
            $first = false;
            $total += $q['total'];
            $snapshots[] = $this->hotelsService->hotelSnapshot($g['room'], $g['stay'], $q)['hotel'];
        }

        return [
            'total' => round($total, 2),
            'hotel_rooms' => $snapshots,
            'hotel' => $snapshots[0],
            'mixed_stay' => $stay,
            'mixed_types' => array_map('intval', $types),
        ];
    }
}
