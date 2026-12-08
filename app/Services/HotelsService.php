<?php

namespace App\Services;

use App\Repositories\HotelRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class HotelsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly HotelRepository $hotels,
        private readonly TravelBookingService $travelBookingService,
        private readonly HotelEnhancementsService $hotelEnhancementsService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Factory $views,
    ) {}

    public function bookedHotelSummary(array $booking, bool $compact = false): string
    {
        $data = json_decode((string) ($booking['flight_details'] ?? ''), true);
        if (! empty($data['hotel_rooms']) && count($data['hotel_rooms']) > 1) {
            $viewData = [];
            foreach ($data['hotel_rooms'] as $part) {
                $viewData['part-rows1'][] = ['value' => $this->bookedHotelSummary(['flight_details' => json_encode(['hotel' => $part])],
                    $compact)];
            }

            return $this->views->make(
                'shared.hotels.booked-hotel-summary.html',
                ['sections' => $viewData ?? []],
            )->render();
        }
        $hotel = $data['hotel'] ?? null;
        if (! $hotel) {
            return '';
        }
        $hotel['property'] = $this->hotelEnhancementsService->hotelPublicProperty($hotel['property']);
        if ($this->siteContextService->currentLanguage() === 'en'
            && ! empty($hotel['room_details']['name_en'])) {
            $hotel['room_name'] = $hotel['room_details']['name_en'];
        }
        $s = $hotel['stay'];
        if ($compact) {
            return $this->views->make(
                'shared.hotels.booked-hotel-summary.booked-hotel-summary',
                ['hotel' => $hotel ?? null, 's' => $s ?? null]
            )->render();
        }
        $viewData = [];
        $viewData['box'] = ['hotel' => $hotel ?? null, 's' => $s ?? null];
        if ($s['children']) {
            $viewData['content'] = ['value' => ' · الأعمار وقت الوصول: '
                .$this->siteContextService->h(implode('، ', $s['child_ages']))];
        }
        $viewData['content-2'] = ['hotel' => $hotel ?? null, 's' => $s ?? null];
        foreach ($hotel['quote']['nightly'] as $night) {
            $viewData['night-rows2'][] = [
                'night' => $night ?? null,
                'travelBookingService' => $this->travelBookingService,
                's' => $s ?? null,
            ];
        }
        foreach ($s['room_adults'] ?? [] as $i => $adults) {
            $viewData['adults-rows3'][] = ['i' => $i ?? null, 'adults' => $adults ?? null, 's' => $s ?? null];
        }
        if (! empty($hotel['room_details'])) {
            $d = $hotel['room_details'];
            $viewData['content-4'] = [
                'hotelEnhancementsService' => $this->hotelEnhancementsService,
                'd' => $d ?? null,
                'hotel' => $hotel ?? null,
            ];
            if (! empty($d['child_fee'])) {
                $viewData['content-5'] = [
                    'travelBookingService' => $this->travelBookingService,
                    'd' => $d ?? null,
                ];
            }
            if (! empty($d['beds'])) {
                $viewData['content-6'] = ['siteContextService' => $this->siteContextService, 'd' => $d ?? null];
            }
            if (! empty($d['area'])) {
                $viewData['content-7'] = ['d' => $d ?? null];
            }
            if (! empty($hotel['refundable']) && isset($d['cancel_days'])) {
                $viewData['content-8'] = ['s' => $s ?? null, 'd' => $d ?? null];
            }
        }
        $viewData['hotel-price-breakdown'] = ['value' => $this->hotelEnhancementsService->hotelPriceBreakdown($hotel['quote'], $s['rooms'])];

        return $this->views->make(
            'shared.hotels.booked-hotel-summary.strong',
            [
                'bodySections' => $viewData ?? [],
                'travelBookingService' => $this->travelBookingService,
                'hotel' => $hotel ?? null,
            ]
        )->render();
    }

    public function hotelProperty(int $id): array
    {

        return $this->hotels->propertyForOffer($id) ?? [
            'offer_id' => $id,
            'official_url' => '',
            'city_id' => '',
            'stars' => 0,
            'address' => '',
            'country' => '',
            'amenities' => '',
            'photos' => '',
            'policies' => '',
            'sample_listing' => 1,
            'check_in_time' => '15:00',
            'check_out_time' => '12:00',
        ];
    }

    public function hotelQueryStay(array $stay): array
    {
        return array_intersect_key(
            $stay,
            array_flip(
                [
                    'date',
                    'end',
                    'rooms',
                    'adults',
                    'children',
                    'child_ages',
                    'stay_type',
                    'room_adults',
                    'room_children',
                ]
            )
        );
    }

    public function hotelQuote(array $room, array $stay, ?int $excludeBooking = null): array
    {
        if ($stay['adults'] > (int) $room['max_adults'] * $stay['rooms']
            || $stay['children'] > (int) $room['max_children'] * $stay['rooms']) {
            throw new \DomainException('الغرفة لا تناسب عدد البالغين أو الأطفال المحدد.');
        }
        foreach ($stay['room_adults'] ?? [] as $i => $adults) {
            if ($adults > (int) $room['max_adults']
                || ($stay['room_children'][$i] ?? 0) > (int) $room['max_children']) {
                throw new \DomainException('عدد الضيوف في إحدى الغرف يتجاوز سعتها.');
            }
        }

        $q = $this->connection->table('hotel_room_dates')
            ->where('room_id', $room['id'])
            ->where('stay_date', '>=', $stay['date'])
            ->where('stay_date', '<', $stay['end'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $dates = [];
        foreach ($q->all() as $row) {
            $dates[$row['stay_date']] = $row;
        }
        $q = $this->connection->query()
            ->fromSub($this->connection->table('hotel_reservations as old')
                ->select('booking_id', 'room_id', 'rooms')
                ->whereNotExists(fn ($query) => $query->from('hotel_reservation_rooms as m')
                    ->whereColumn('m.booking_id', 'old.booking_id'))
                ->unionAll($this
                    ->connection->table('hotel_reservation_rooms')
                    ->select('booking_id', 'room_id', 'rooms')), 'r')
            ->join('bookings as b', 'b.id', '=', 'r.booking_id')
            ->select('b.travel_date', 'b.end_date',
                'r.rooms')
            ->where('r.room_id', $room['id'])
            ->where('b.travel_date', '<', $stay['end'])
            ->where('b.end_date', '>', $stay['date'])
            ->whereRaw("(b.status IN ('paid','paid_demo','company_credit') OR (b.status='pending_payment' AND "
                    .'(b.hold_expires_at IS NULL OR b.hold_expires_at>NOW())))')
            ->when($excludeBooking, fn ($query) => $query->where('b.id', '<>', $excludeBooking))
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $reservations = $q->all();
        $nightly = [];
        $left = null;
        $total = 0;
        for ($day = new \DateTimeImmutable($stay['date']); $day->format('Y-m-d') < $stay['end']; $day = $day
            ->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $d = $dates[$date] ?? [];
            $occupied = 0;
            foreach ($reservations as $reservation) {
                if ($reservation['travel_date'] <= $date
                    && $reservation['end_date'] > $date) {
                    $occupied += (int) $reservation['rooms'];
                }
            }
            $available = ! empty($d['closed']) ? 0 : max(0, (int) ($d['inventory'] ?? $room['inventory']) -
                (int)
                $occupied);
            $left = $left === null ? $available : min($left, $available);
            $price = round((float) ($d['price'] ?? $room['price']), 2);
            $total += $price * $stay['rooms'];
            $nightly[] = ['date' => $date, 'price' => $price];
        }
        if (! $nightly) {
            throw new \DomainException('حدد تاريخ الإقامة.');
        }
        $subtotal = round($total, 2);
        $property = $this->hotelEnhancementsService->hotelDetails($this->hotelProperty((int) $room['offer_id']));
        $details = $this->hotelEnhancementsService->hotelDetails($room);
        $childTotal = count(
            array_filter(
                $stay['child_ages'],
                fn ($age) => $age >= ($details['child_fee_age'] ?? 0)
            )
        ) * (float) ($details['child_fee'] ?? 0) * $stay['nights'];
        $service = (float) ($property['service_fee'] ?? 0);
        $cleaning = (float) ($property['cleaning_fee'] ?? 0);
        $rate = (float) ($property['tax_rate'] ?? 0);
        $included = ($property['tax_mode'] ?? 'exclusive') === 'included';
        $base = $subtotal + $childTotal + $service + $cleaning;
        $tax = round($included ? $base * $rate / (100 + $rate) : $base * $rate / 100, 2);
        $total = $base + ($included ? 0 : $tax);

        return [
            'subtotal' => $subtotal,
            'child_total' => round($childTotal, 2),
            'service_fee' => $service,
            'cleaning_fee' => $cleaning,
            'tax' => $tax,
            'tax_rate' => $rate,
            'tax_included' => $included,
            'nightly' => $nightly,
            'total' => round($total, 2),
            'available_rooms' => $left,
            'available' => $left >= $stay['rooms'],
        ];
    }

    public function hotelRoom(int $id): ?array
    {

        return $this->hotels->activeRoom($id);
    }

    public function hotelSearchControls(array $input = []): string
    {
        $to = (string) ($input['to'] ?? '');
        $viewData = [];
        $viewData['hotel-search-controls'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'to' => $to ?? null,
            'input' => $input ?? null,
        ];
        foreach (['date' => ['الوصول', 'Arrival'], 'end' => ['المغادرة', 'Departure']] as $key => $label) {
            $viewData['label-rows1'][] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
                'key' => $key ?? null,
                'input' => $input ?? null,
            ];
        }
        foreach ([
            'rooms' => [['الغرف', 'Rooms'], 1, 6, 1],
            'adults' => [['البالغون', 'Adults'], 1, 12, 1],
            'children' => [['الأطفال', 'Children'], 0, 10, 0],
        ] as $key => [$label, $min, $max, $default]) {
            $itemViewIndex2 = ($itemViewIndex2 ?? -1) + 1;
            $viewData['item-rows2'][$itemViewIndex2]['label-2'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
                'key' => $key ?? null,
            ];
            for ($n = $min; $n <= $max; $n++) {
                $viewData['item-rows2'][$itemViewIndex2]['item-rows3'][] = [
                    'n' => $n ?? null,
                    'input' => $input ?? null,
                    'key' => $key ?? null,
                    'default' => $default ?? null,
                ];
            }
            $viewData['item-rows2'][$itemViewIndex2]['content'] = true;
        }
        $viewData['hotel-child-ages'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'input' => $input ?? null,
        ];

        return $this->views->make('shared.hotels.hotel-search-controls.link', ['bodySections' => $viewData ??
            []])->render();
    }

    public function hotelSnapshot(array $room, array $stay, array $quote): array
    {
        return [
            'hotel' => [
                'offer_id' => $room['offer_id'],
                'room_id' => $room['id'],
                'title' => $room['title'],
                'city' => $room['city_to'],
                'room_name' => $room['name'],
                'room_details' => $this->hotelEnhancementsService->hotelDetails($room),
                'stay' => $stay,
                'quote' => $quote,
                'breakfast' => (bool) $room['breakfast'],
                'refundable' => (bool) $room['refundable'],
                'property' => $this->hotelProperty((int) $room['offer_id']),
            ],
        ];
    }

    public function hotelStay(array $input, bool $datesRequired = true): array
    {
        $start = (string) ($input['date'] ?? $input['travel_date'] ?? '');
        $end = (string) ($input['end'] ?? $input['end_date'] ?? '');
        if ($datesRequired
            && (! $this->siteContextService->validDate($start)
                || ! $this->siteContextService->validDate($end)
                || $start < date('Y-m-d')
                || $end <= $start)) {
            throw new \DomainException('اختر تاريخ وصول صحيحًا ومغادرة بعد الوصول.');
        }
        $nights = $this->siteContextService->validDate($start)
            && $this->siteContextService->validDate($end)
            && $end > $start ? (int) (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days
                : 0;
        if ($nights > 90) {
            throw new \DomainException('الحد الأقصى للإقامة 90 ليلة.');
        }
        $rooms = (int) ($input['rooms'] ?? 1);
        $adults = (int) ($input['adults'] ?? $input['guests'] ?? 1);
        $children = (int) ($input['children'] ?? 0);
        $type = (string) ($input['stay_type'] ?? ($children ? 'family' : 'individual'));
        if ($rooms < 1 || $rooms > 6 || $adults < $rooms || $adults > 12
            || $children < 0
            || $children > 10
            || $adults + $children > 18
            || ! in_array($type, ['individual', 'family'], true)) {
            throw new \DomainException('راجع الغرف والضيوف: بالغ واحد على الأقل لكل غرفة، وحتى 18 ضيفًا.');
        }
        $ages = (array) ($input['child_ages'] ?? []);
        if ($children > 0 && count($ages) !== $children) {
            throw new \DomainException('حدد عمر كل طفل وقت تسجيل الوصول.');
        }
        foreach ($ages as $age) {
            if (! is_scalar($age) || ! ctype_digit((string) $age) || (int) $age > 17) {
                throw new \DomainException('عمر الطفل من صفر إلى 17 سنة.');
            }
        }
        if ($children === 0) {
            $ages = [];
        }
        $allocation = [];
        $givenA = $input['room_adults'] ?? null;
        $givenC = $input['room_children'] ?? null;
        if ($givenA !== null || $givenC !== null) {
            if (! is_array($givenA) || ! is_array($givenC) || count($givenA) !== $rooms
                || count($givenC) !== $rooms) {
                throw new \DomainException('راجع توزيع الضيوف على الغرف.');
            }
            foreach ($givenA as $i => $a) {
                $c = $givenC[$i] ?? null;
                if (! is_scalar($a) || ! is_scalar($c) || ! ctype_digit((string) $a)
                    || ! ctype_digit((string) $c)
                    || (int) $a < 1
                    || (int) $a > 12
                    || (int) $c > 10) {
                    throw new \DomainException('كل غرفة تحتاج بالغًا واحدًا على الأقل.');
                }
                $allocation[] = ['adults' => (int) $a, 'children' => (int) $c];
            }
            if (array_sum(array_column($allocation, 'adults')) !== $adults
                || array_sum(array_column($allocation, 'children')) !== $children) {
                throw new \DomainException('توزيع الغرف لا يطابق العدد الإجمالي للضيوف.');
            }
        } else {
            for ($i = 0; $i < $rooms; $i++) {
                $allocation[] = [
                    'adults' => intdiv($adults, $rooms) + ($i < $adults % $rooms ? 1 : 0),
                    'children' => intdiv($children, $rooms) + ($i < $children % $rooms ? 1 : 0),
                ];
            }
        }

        return [
            'room_adults' => array_column($allocation, 'adults'),
            'room_children' => array_column($allocation, 'children'),
            'date' => $start,
            'end' => $end,
            'nights' => $nights,
            'rooms' => $rooms,
            'adults' => $adults,
            'children' => $children,
            'child_ages' => array_map('intval', $ages),
            'stay_type' => $type,
        ];
    }
}
