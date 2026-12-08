<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

#[Scoped]
final class AdminHotelsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly HotelEnhancementsService $hotelEnhancementsService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminHotelRender(): array
    {
        $english = $this->siteContextService->currentLanguage() === 'en';
        $panels = [];
        if (! $this->adminHotelSchemaReady()) {
            $panels[] = $this->views->make('admin.hotels.admin-hotel-render.admin-hotel-schema-error', ['english' => $english]);

            return $panels;
        }
        $hotels = $this->connection->table('offers')
            ->where('kind', 'hotel')
            ->orderByRaw('title')
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
        $id = $this->siteContextService->queryId('offers', 'hotel') ?: (int) ($hotels[0]['id'] ?? 0);
        $responseData = [];
        $responseData['box'] = true;
        foreach ($hotels as $o) {
            $responseData['o-rows1'][] = ['o' => $o ?? null, 'id' => $id ?? null];
        }
        $responseData['btn'] = true;
        $panels[] = $this->views->make(
            'admin.hotels.admin-hotel-render.panel-2',
            ['sections' => $responseData ?? [], 'english' => $english],
        );
        if (! $id) {
            return $panels;
        }
        $p = $this->hotelsService->hotelProperty($id);
        $responseData = [];
        $responseData['box-2'] = ['adminToolsService' => $this->adminToolsService, 'id' => $id ?? null];
        $selectedCity = '';
        foreach ($hotels as $hotel) {
            if ((int) $hotel['id'] === $id) {
                $selectedCity = $hotel['city_to'];
            }
        }
        $responseData['hotel-search-controls'] = ['selectedCity' => $selectedCity ?? null, 'p' => $p ?? null];
        foreach ([
            'country' => ($english ? 'Country' : 'الدولة'),
            'address' => ($english ? 'Address' : 'العنوان'),
            'stars' => ($english ? 'Star rating (0–5)' : 'عدد النجوم 0–5'),
            'check_in_time' => ($english ? 'Check-in time' : 'تسجيل الوصول'),
            'check_out_time' => ($english ? 'Check-out time' : 'المغادرة'),
            'official_url' => ($english ? 'Official website (HTTPS)' : 'الموقع الرسمي HTTPS'),
        ] as $key => $label) {
            $responseData['label-rows1'][] = ['label' => $label ?? null, 'key' => $key ?? null, 'p' => $p ??
                null];
        }
        foreach ([
            'amenities' => ($english ? 'Amenities, comma-separated (Wi-Fi, pool, parking)' : 'المرافق مفصولة بفاصلة: واي فاي,مسبح,مواقف'),
            'photos' => ($english ? 'Hotel photo gallery: one HTTPS URL per line' : 'معرض صور الفندق: رابط HTTPS في كل سطر'),
            'policies' => ($english ? 'Stay, cancellation, and check-in policies' : 'سياسة الإقامة والإلغاء ومتطلبات تسجيل الوصول'),
        ] as $key => $label) {
            $labelViewIndex2 = ($labelViewIndex2 ?? -1) + 1;
            $responseData['label-rows2'][$labelViewIndex2]['label-2'] = ['label' => $label ?? null, 'key' => $key ?? null, 'p' => $p ?? null];
        }
        $responseData['checkline'] = [
            'hotelEnhancementsService' => $this->hotelEnhancementsService,
            'p' => $p ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.hotels.admin-hotel-render.panel-3',
            ['sections' => $responseData ?? [], 'english' => $english],
        );

        $q = $this->connection->table('hotel_rooms')
            ->where('offer_id', $id)
            ->orderByRaw('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rooms = $q->all();
        $edit = null;
        foreach ($rooms as $r) {
            if ((int) $r['id'] === $this->siteContextService->queryId('hotel_rooms', 'room')) {
                $edit = $r;
            }
        }
        $responseData = [];
        $responseData['box-3'] = [
            'edit' => $edit ?? null,
            'adminToolsService' => $this->adminToolsService,
            'id' => $id ?? null,
        ];
        foreach ([
            'name' => [($english ? 'Room name' : 'اسم الغرفة'), ($english ? 'Standard room' : 'غرفة قياسية')],
            'price' => [($english ? 'Room price per night' : 'سعر الغرفة لليلة'), 100],
            'inventory' => [($english ? 'Available rooms' : 'عدد الغرف المتاحة'), 10],
            'max_adults' => [($english ? 'Maximum adults per room' : 'أقصى بالغين لكل غرفة'), 2],
            'max_children' => [($english ? 'Maximum children per room' : 'أقصى أطفال لكل غرفة'), 2],
        ] as $key => [$label, $value]) {
            $responseData['item-rows1'][] = [
                'label' => $label ?? null,
                'key' => $key ?? null,
                'edit' => $edit ?? null,
                'value' => $value ?? null,
            ];
        }
        $responseData['hotel-extra-fields'] = ['value' => $this->hotelEnhancementsService->hotelExtraFields('room', $edit ?? [])];
        foreach ([
            'breakfast' => ($english ? 'Breakfast included' : 'الإفطار مشمول'),
            'refundable' => ($english ? 'Refundable according to policy' : 'قابل للإلغاء وفق السياسة'),
            'active' => ($english ? 'Room is active' : 'الغرفة منشورة'),
        ] as $key => $label) {
            $labelViewIndex2 = ($labelViewIndex2 ?? -1) + 1;
            $responseData['label-rows2'][$labelViewIndex2]['checkline-2'] = [
                'key' => $key ?? null,
                'edit' => $edit ?? null,
                'label' => $label ?? null,
            ];
        }
        $responseData['btn-2'] = true;
        foreach ($rooms as $r) {
            $responseData['r-rows3'][] = [
                'r' => $r ?? null,
                'travelBookingService' => $this->travelBookingService,
                'id' => $id ?? null,
            ];
        }
        $responseData['box-4'] = ['adminToolsService' => $this->adminToolsService, 'id' => $id ?? null];
        foreach ($rooms as $r) {
            $responseData['r-rows4'][] = ['r' => $r ??
            null];
        }
        $responseData['checkline-3'] = true;
        $panels[] = $this->views->make(
            'admin.hotels.admin-hotel-render.panel-4',
            ['sections' => $responseData ?? [], 'english' => $english],
        );

        return $panels;
    }

    public function adminHotelSave(): never
    {
        $this->adminToolsService->adminRequire('hotels');
        if (! $this->adminHotelSchemaReady()) {
            throw new \DomainException(
                ('جداول الفنادق والغرف غير مكتملة. استورد '
                    .'database/migrate_hotels.sql ثم أعد المحاولة.')
            );
        }
        $kind = (string) ($this->request->post('hotel_action') ?? '');
        $offer = (int) ($this->request->post('offer_id') ?? 0);
        try {

            $q = $this->connection->table('offers')
                ->where('id', $offer)
                ->where('kind', 'hotel')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $o = $q->first(null, false);
            if (! $o) {
                throw new \DomainException('أضف الفندق أولًا من تبويب العروض ثم اختره هنا.');
            }
            $this->connection->beginTransaction();
            $this->connection->table('offers')
                ->select('id')
                ->where('id', $offer)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ($kind === 'property') {
                $country = trim((string) ($this->request->post('country') ?? ''));
                $address = trim((string) ($this->request->post('address') ?? ''));
                $stars = (int) ($this->request->post('stars') ?? 0);
                $amenities = trim((string) ($this->request->post('amenities') ?? ''));
                $policies = trim((string) ($this->request->post('policies') ?? ''));
                $url = trim((string) ($this->request->post('official_url') ?? ''));
                $photos = trim((string) ($this->request->post('photos') ?? ''));
                $cityId = trim((string) ($this->request->post('city_id') ?? ''));
                if (mb_strlen($country) > 100 || mb_strlen($address) > 250 || $stars < 0
                    || $stars > 5
                    || mb_strlen($amenities) > 2000
                    || mb_strlen($policies) > 5000
                    || strlen($photos) > 5000
                    || $cityId !== '' && ! ctype_digit($cityId)) {
                    throw new \DomainException('راجع بيانات الفندق.');
                }
                foreach (array_filter([$url, ...explode("\n", $photos)]) as $photo) {
                    if (! filter_var(trim($photo), FILTER_VALIDATE_URL)
                        || ! str_starts_with(trim($photo), 'https://')
                        || strlen(trim($photo)) > 500) {
                        throw new \DomainException('استخدم روابط HTTPS صحيحة للصور والموقع الرسمي.');
                    }
                }
                $in = (string) ($this->request->post('check_in_time') ?? '');
                $out = (string) ($this->request->post('check_out_time') ?? '');
                foreach ([$in, $out] as $time) {
                    if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
                        throw new \DomainException('راجع أوقات تسجيل الوصول والمغادرة.');
                    }
                }
                if ((($this->request->post('to') ?? null) !== null)) {
                    $city = trim((string) $this->request->post('to'));
                    if (mb_strlen($city) < 2 || mb_strlen($city) > 100) {
                        throw new \DomainException('اختر مدينة صحيحة للفندق.');
                    }
                    $this->connection->table('offers')
                        ->where('id', $offer)
                        ->update([
                            'city_to' => $city,
                        ]);
                }
                $this->connection->table('hotel_properties')
                    ->upsert([
                        'offer_id' => $offer,
                        'city_id' => $cityId ?: null,
                        'country' => $country,
                        'address' => $address,
                        'stars' => $stars,
                        'amenities' => $amenities,
                        'photos' => $photos,
                        'policies' => $policies,
                        'official_url' => $url ?: null,
                        'sample_listing' => (($this->request->post('sample_listing') ?? null) !== null) ? 1 : 0,
                        'check_in_time' => $in,
                        'check_out_time' => $out,
                    ], ['offer_id'], [
                        'city_id',
                        'country',
                        'address',
                        'stars',
                        'amenities',
                        'photos',
                        'policies',
                        'official_url',
                        'sample_listing',
                        'check_in_time',
                        'check_out_time',
                    ]);
                $this->hotelEnhancementsService->hotelExtraSave('property', $offer);
            } elseif ($kind === 'room') {
                $id = (int) ($this->request->post('room_id') ?? 0);
                $name = trim((string) ($this->request->post('name') ?? ''));
                $price = $this->request->post('price') ?? '';
                $inventory = (int) ($this->request->post('inventory') ?? -1);
                $adults = (int) ($this->request->post('max_adults') ?? 0);
                $children = (int) ($this->request->post('max_children') ?? -1);
                if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || ! is_numeric($price)
                    || (float) $price <= 0
                    || (float) $price > 10000000
                    || $inventory < 0
                    || $inventory > 1000
                    || $adults < 1
                    || $adults > 12
                    || $children < 0
                    || $children > 10) {
                    throw new \DomainException('راجع اسم الغرفة والسعر والسعة والمخزون.');
                }
                $values = [
                    $name,
                    round((float) $price, 2),
                    $inventory,
                    $adults,
                    $children,
                    (($this->request->post('breakfast') ?? null) !== null) ? 1 : 0,
                    (($this->request->post('refundable') ?? null) !== null) ? 1 : 0,
                    (($this->request->post('active') ?? null) !== null) ? 1 : 0,
                ];
                if ($id) {
                    $savedRoomId = $id;

                    $q = $this->connection->table('hotel_rooms')
                        ->where('id', $id)
                        ->where('offer_id', $offer)
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $old = $q->first(null, false);
                    if (! $old) {
                        throw new \DomainException('الغرفة غير موجودة.');
                    }

                    $q = $this->connection->table('hotel_reservations as r')
                        ->join('bookings as b', 'b.id', '=', 'r.booking_id')
                        ->select('b.id', 'b.travel_date', 'b.end_date', 'r.rooms', 'r.adults', 'r.children')
                        ->where('r.room_id', $id)
                        ->whereRaw('b.status IN (\'pending_payment\',\'paid\',\'paid_demo\',\'company_credit\')')
                        ->whereRaw('b.end_date>CURDATE()')
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $pending = $q->all();
                    $used = [];
                    foreach ($pending as $b) {
                        if ($adults * $b['rooms'] < $b['adults']
                            || $children * $b['rooms'] < $b['children']) {
                            throw new \DomainException('السعة الجديدة لا تناسب ضيوف أحد الحجوزات الحالية.');
                        }
                        for ($day = new \DateTimeImmutable(max(date('Y-m-d'), $b['travel_date'])); $day->format('Y-m-d') < $b['end_date']; $day = $day->modify('+1 day')) {
                            $d = $day->format('Y-m-d');
                            $used[$d] = ($used[$d] ?? 0) + $b['rooms'];
                        }
                    }
                    if ($used && max($used) > $inventory) {
                        throw new \DomainException('مخزون الغرفة أقل من الحجوزات القائمة.');
                    }
                    $this->connection->table('hotel_rooms')
                        ->where('id', $id)
                        ->where('offer_id', $offer)
                        ->update(array_combine(['name', 'price', 'inventory', 'max_adults', 'max_children',
                            'breakfast', 'refundable', 'active'], $values));
                } else {
                    $savedRoomId = (int) $this->connection->table('hotel_rooms')
                        ->insertGetId(array_combine([
                            'name',
                            'price',
                            'inventory',
                            'max_adults',
                            'max_children',
                            'breakfast',
                            'refundable',
                            'active',
                            'offer_id',
                        ], [...$values, $offer]));
                }
                $this->connection->table('offers')
                    ->where('offer_id', $offer)
                    ->whereRaw(('active=1) WHERE id=? AND EXISTS(SELECT 1 FROM hotel_rooms '
                                            .'WHERE offer_id=?'),
                        [$offer, $offer])
                    ->whereRaw('active=1)')
                    ->update([
                        'price' => $this->connection->raw('(SELECT MIN(price) FROM hotel_rooms'),
                    ]);
                $this->hotelEnhancementsService->hotelExtraSave('room', $savedRoomId);
            } elseif ($kind === 'date') {
                $id = (int) ($this->request->post('room_id') ?? 0);
                $date = (string) ($this->request->post('stay_date') ?? '');
                $price = trim((string) ($this->request->post('price') ?? ''));
                $inventory = trim((string) ($this->request->post('inventory') ?? ''));

                $q = $this->connection->table('hotel_rooms')
                    ->where('id', $id)
                    ->where('offer_id', $offer)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $room = $q->first(null, false);
                if (! $room || ! $this->siteContextService->validDate($date)
                    || $date < date('Y-m-d')
                    || $price !== ''
                        && (! is_numeric($price) || (float) $price <= 0 || (float) $price > 10000000)
                    || $inventory !== ''
                        && (! ctype_digit($inventory) || (int) $inventory > 1000)) {
                    throw new \DomainException('راجع إعدادات تاريخ الغرفة.');
                }

                $q = $this->connection->table('hotel_reservations as r')
                    ->join('bookings as b', 'b.id', '=', 'r.booking_id')
                    ->selectRaw('COALESCE(SUM(r.rooms),0)')
                    ->where('r.room_id', $id)
                    ->where('b.travel_date', '<=', $date)
                    ->where('b.end_date', '>', $date)
                        ->whereRaw('b.status IN (\'pending_payment\',\'paid\',\'paid_demo\',\'company_credit\')')
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $used = (int) (array_values($q->first(null, []))[0] ?? false);
                $cap = $inventory === '' ? $room['inventory'] : (int) $inventory;
                if ((($this->request->post('remove') ?? null) !== null)) {
                    $cap = $room['inventory'];
                }
                if ($used > $cap) {
                    throw new \DomainException('المخزون الجديد أقل من الحجوزات القائمة.');
                }
                if ((($this->request->post('remove') ?? null) !== null)) {
                    $this->connection->table('hotel_room_dates')
                        ->where('room_id', $id)
                        ->where('stay_date', $date)
                        ->delete();
                } else {
                    $this->connection->table('hotel_room_dates')
                        ->upsert([
                            'room_id' => $id,
                            'stay_date' => $date,
                            'price' => $price === '' ? null : $price,
                            'inventory' => $inventory === '' ? null : $inventory,
                            'closed' => (($this->request->post('closed') ?? null) !== null) ? 1 : 0,
                        ], ['room_id', 'stay_date'], [
                            'price',
                            'inventory',
                            'closed',
                        ]);
                }
            } else {
                throw new \DomainException('إجراء غير صحيح.');
            }
            $this->adminToolsService->adminAudit('hotel', (string) $offer, $kind);
            $this->connection->commit();
            $this->siteContextService->flash('تم حفظ إعدادات الفندق.');
        } catch (\DomainException $e) {
            if ($this->connection->transactionLevel()) {
                $this->connection->rollBack();
            }
            $this->siteContextService->flash($e->getMessage());
        }
        $this->travelBookingService->redirect('/admin/hotels?hotel='.$offer);
    }

    public function adminHotelSchemaReady(): bool
    {
        $required = [
            'hotel_properties' => ['offer_id', 'details'],
            'hotel_rooms' => [
                'id',
                'offer_id',
                'name',
                'price',
                'inventory',
                'max_adults',
                'max_children',
                'breakfast',
                'refundable',
                'active',
                'details',
            ],
            'hotel_room_dates' => ['room_id', 'stay_date', 'price', 'inventory', 'closed'],
            'hotel_reservations' => [
                'booking_id',
                'room_id',
                'rooms',
                'adults',
                'children',
                'child_ages',
                'stay_type',
            ],
        ];
        try {
            foreach ($required as $table => $columns) {
                $actual = $this->connection->getSchemaBuilder()->getColumnListing($table);
                if (array_diff($columns, $actual)) {
                    return false;
                }
            }
        } catch (QueryException $error) {
            if (in_array((string) $error->getCode(), ['42S02', '42S22'], true)) {
                return false;
            }
            throw $error;
        }

        return true;
    }
}
