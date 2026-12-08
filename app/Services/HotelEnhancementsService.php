<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

#[Scoped]
final class HotelEnhancementsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly HotelsReadyService $hotelsReadyService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
        private readonly CatalogTranslations $translations,
    ) {}

    public function hotelAdvancedFilters(array $input): string
    {
        $viewData = [];
        $viewData['label'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        foreach ([
            'room_only' => ['بدون وجبات', 'Room only'],
            'breakfast' => ['الإفطار', 'Breakfast'],
            'half_board' => ['نصف إقامة', 'Half board'],
            'full_board' => ['إقامة كاملة', 'Full board'],
            'all_inclusive' => ['شامل جميع الوجبات', 'All inclusive'],
        ] as $key => $label) {
            $viewData['label-rows1'][] = [
                'key' => $key ?? null,
                'input' => $input ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
            ];
        }

        return $this->views->make(
            'shared.hotel-enhancements.hotel-advanced-filters.checkline',
            [
                'bodySections' => $viewData ?? [],
                'input' => $input ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
            ]
        )->render();
    }

    public function hotelDetails(array $row): array
    {
        $details = json_decode((string) ($row['details'] ?? ''), true) ?: [];
        foreach (['name_en', 'country_en', 'address_en', 'amenities_en', 'policies_en'] as $column) {
            if (! empty($row[$column])) {
                $details[$column] = $row[$column];
            }
        }

        return $details;
    }

    public function hotelExtraFields(string $kind, array $row): string
    {
        $d = $this->hotelDetails($row);
        $isEnglish = $this->siteContextService->currentLanguage() === 'en';
        $viewData = [];
        $fields = $kind === 'property' ? [
            'tax_rate' => [($isEnglish ? 'Tax rate (%)' : 'نسبة الضريبة %'), 'number', 0],
            'service_fee' => [($isEnglish ? 'Service fee per stay' : 'رسوم الخدمة لكل إقامة'), 'number', 0],
            'cleaning_fee' => [($isEnglish ? 'Cleaning fee per stay' : 'رسوم التنظيف لكل إقامة'), 'number', 0],
        ] : [
            'beds' => [($isEnglish ? 'Bed type and count' : 'نوع وعدد الأسرّة'), 'text', ''],
            'area' => [($isEnglish ? 'Room area (m²)' : 'مساحة الغرفة بالمتر المربع'), 'number', 0],
            'cancel_days' => [($isEnglish ? 'Free cancellation (days before arrival)' : 'الإلغاء المجاني قبل الوصول بعدد أيام'), 'number', 0],
            'child_fee' => [($isEnglish ? 'Eligible child fee per night' : 'رسوم الطفل المؤهل لكل ليلة'), 'number', 0],
            'child_fee_age' => [($isEnglish ? 'Child fee applies from age' : 'تبدأ رسوم الطفل من عمر'), 'number', 0],
        ];
        foreach ($fields as $key => [$label, $type, $default]) {
            $viewData['item-rows1'][] = [
                'label' => $label ?? null,
                'key' => $key ?? null,
                'type' => $type ?? null,
                'd' => $d ?? null,
                'default' => $default ?? null,
            ];
        }
        if ($kind === 'property') {
            $viewData['hotel-admin-location'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
            foreach ([
                'latitude' => ['خط العرض', 'Latitude'],
                'longitude' => ['خط الطول', 'Longitude'],
            ] as $key => $label) {
                $viewData['label-rows2'][] = [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'label' => $label ?? null,
                    'key' => $key ?? null,
                    'd' => $d ?? null,
                ];
            }
            $options = [
                'exclusive' => ['الضريبة تضاف للسعر', 'Tax added to the price'],
                'included' => ['الضريبة مشمولة في السعر', 'Tax included in the price'],
            ];
        } else {
            $options = [
                'room_only' => ['بدون وجبات', 'Room only'],
                'breakfast' => ['الإفطار', 'Breakfast'],
                'half_board' => ['نصف إقامة', 'Half board'],
                'full_board' => ['إقامة كاملة', 'Full board'],
                'all_inclusive' => ['شامل جميع الوجبات', 'All inclusive'],
            ];
        }
        $name = $kind === 'property' ? 'tax_mode' : 'meal_plan';
        $viewData['label-2'] = ['kind' => $kind ?? null, 'name' => $name ?? null];
        foreach ($options as $key => $label) {
            $viewData['label-rows3'][] = [
                'key' => $key ?? null,
                'd' => $d ?? null,
                'name' => $name ?? null,
                'kind' => $kind ?? null,
                'row' => $row ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
            ];
        }
        $viewData['content'] = true;
        if ($kind === 'room') {
            foreach ([
                'description' => ($isEnglish ? 'Room description' : 'وصف الغرفة'),
                'amenities' => ($isEnglish ? 'Room amenities, comma-separated' : 'مرافق الغرفة مفصولة بفاصلة'),
                'photos' => ($isEnglish ? 'Room photos: one HTTPS URL per line' : 'صور الغرفة: رابط HTTPS في كل سطر'),
            ] as $key => $label) {
                $viewData['label-rows4'][] = ['label' => $label ?? null, 'key' => $key ?? null, 'd' => $d ??
                    null];
            }
        }
        $english = $kind === 'property' ? [
            'title_en' => 'Hotel name (English)',
            'country_en' => 'Country (English)',
            'address_en' => 'Address (English)',
            'policies_en' => 'Policies (English)',
            'amenities_en' => 'Amenities (English, comma-separated)',
        ] : [
            'name_en' => 'Room name (English)',
            'beds_en' => 'Beds (English)',
            'description_en' => 'Description (English)',
            'amenities_en' => 'Room amenities (English, comma-separated)',
        ];
        foreach ($english as $key => $label) {
            $viewData['label-rows5'][] = ['label' => $label ?? null, 'key' => $key ?? null, 'd' => $d ?? null];
        }

        return $this->views->make(
            'shared.hotel-enhancements.hotel-extra-fields.html',
            ['sections' => $viewData ?? [], 'english' => $isEnglish],
        )->render();
    }

    public function hotelExtraSave(string $kind, int $id): void
    {
        $table = $kind === 'property' ? 'hotel_properties' : 'hotel_rooms';
        $key = $kind === 'property' ? 'offer_id' : 'id';
        $details = $this->connection->table($table)
            ->where($key, $id)
            ->value('details');
        $d = json_decode((string) $details, true) ?: [];
        $text = $kind === 'property' ? [
            'latitude',
            'longitude',
            'tax_mode',
            'title_en',
            'country_en',
            'address_en',
            'policies_en',
            'amenities_en',
        ] : [
            'beds',
            'description',
            'photos',
            'amenities',
            'meal_plan',
            'name_en',
            'beds_en',
            'description_en',
            'amenities_en',
        ];
        foreach ($text as $field) {
            if ((($this->request->post('extra_'.$field) ?? null) !== null)) {
                $v = trim((string) $this->request->post('extra_'.$field));
                if (strlen($v) > 5000) {
                    throw new \DomainException('بيانات التفاصيل أطول من المسموح.');
                }
                $d[$field] = $v;
            }
        }
        $numbers = $kind === 'property' ? ['tax_rate' => 100, 'service_fee' => 100000, 'cleaning_fee' => 100000]
            : [
                'area' => 1000,
                'cancel_days' => 365,
                'child_fee' => 100000,
                'child_fee_age' => 17,
            ];
        foreach ($numbers as $field => $max) {
            if ((($this->request->post('extra_'.$field) ?? null) !== null)) {
                $v = $this->request->post('extra_'.$field);
                if (! is_numeric($v) || (float) $v < 0 || (float) $v > $max) {
                    throw new \DomainException('راجع الرسوم ومساحة الغرفة وسياسة الإلغاء.');
                }
                if (in_array($field, ['cancel_days', 'child_fee_age'], true)
                    && (float) $v !== (float) (int) $v) {
                    throw new \DomainException('الأيام والأعمار أعداد صحيحة.');
                }
                $d[$field] = (float) $v;
            }
        }
        if ($kind === 'property') {
            foreach (['latitude' => 90, 'longitude' => 180] as $field => $max) {
                if (($d[$field] ?? '') !== ''
                    && (! is_numeric($d[$field]) || abs((float) $d[$field]) > $max)) {
                    throw new \DomainException('إحداثيات الموقع غير صحيحة.');
                }
            }
            if (! in_array($d['tax_mode'] ?? 'exclusive', ['exclusive', 'included'], true)) {
                throw new \DomainException('نوع الضريبة غير صحيح.');
            }
        } else {
            foreach (array_filter(explode("\n", $d['photos'] ?? '')) as $photo) {
                if (! filter_var(trim($photo), FILTER_VALIDATE_URL)
                    || ! str_starts_with(trim($photo), 'https://')) {
                    throw new \DomainException('استخدم روابط HTTPS صحيحة للصور.');
                }
            }
            if (! in_array(
                $d['meal_plan'] ?? 'room_only',
                [
                    'room_only',
                    'breakfast',
                    'half_board',
                    'full_board',
                    'all_inclusive',
                ],
                true
            )) {
                throw new \DomainException('خطة الوجبات غير صحيحة.');
            }
        }
        if ($kind === 'room' && (($this->request->post('extra_meal_plan') ?? null) !== null)) {
            $this->connection->table('hotel_rooms')
                ->where('id', $id)
                ->update([
                    'breakfast' => $d['meal_plan'] === 'room_only' ? 0 : 1,
                ]);
        }
        $row = (array) $this->connection->table($table)->where($key, $id)->first();
        $updates = [];
        foreach (config("catalog.tables.{$table}.fields") as $source => $column) {
            $updates[$column] = trim((string) ($d[$column] ?? ''))
                ?: $this->translations->english($row[$source] ?? '', true);
        }
        if ($kind === 'property' && ! empty($d['title_en'])) {
            $this->connection->table('offers')->where('id', $id)->update(['title_en' => $d['title_en']]);
        }
        $updates['details'] = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->connection->table($table)->where($key, $id)->update($updates);
    }

    public function hotelMealLabel(array $details, bool $breakfast = false): string
    {
        return [
            'room_only' => 'بدون وجبات',
            'breakfast' => 'الإفطار مشمول',
            'half_board' => 'نصف إقامة',
            'full_board' => 'إقامة كاملة',
            'all_inclusive' => 'شامل جميع الوجبات',
        ][$details['meal_plan'] ?? ($breakfast ? 'breakfast' : 'room_only')] ?? 'بدون وجبات';
    }

    public function hotelNightlyDetails(array $quote, int $rooms): string
    {
        $viewData = [];
        $viewData['hotel-nightly'] = true;
        foreach ($quote['nightly'] as $night) {
            $viewData['night-rows1'][] = [
                'night' => $night ?? null,
                'travelBookingService' => $this->travelBookingService,
                'rooms' => $rooms ?? null,
            ];
        }

        return $this->views->make(
            'shared.hotel-enhancements.hotel-nightly-details.content-2',
            ['bodySections' => $viewData ?? []]
        )->render();
    }

    public function hotelPriceBreakdown(array $quote, int $rooms): string
    {
        if (! isset($quote['subtotal'])) {
            return '';
        }
        $viewData = [];
        $viewData['hotel-price-breakdown'] = true;
        foreach ([
            'subtotal' => 'سعر الغرف لجميع الليالي',
            'child_total' => 'رسوم الأطفال',
            'service_fee' => 'رسوم الخدمة',
            'cleaning_fee' => 'رسوم التنظيف',
            'tax' => 'الضريبة',
        ] as $key => $label) {
            $viewData['label-rows1'][] = [
                'label' => $label ?? null,
                'key' => $key ?? null,
                'quote' => $quote ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }

        return $this->views->make(
            'shared.hotel-enhancements.hotel-price-breakdown.hotel-grand-total',
            [
                'bodySections' => $viewData ?? [],
                'travelBookingService' => $this->travelBookingService,
                'quote' => $quote ?? null,
            ]
        )->render();
    }

    public function hotelPublicProperty(array $property): array
    {
        if ($this->siteContextService->currentLanguage() !== 'en') {
            return $property;
        }
        $d = $this->hotelDetails($property);
        foreach (['country', 'address', 'policies', 'amenities'] as $key) {
            if (! empty($d[$key.'_en'])) {
                $property[$key] = $d[$key.'_en'];
            }
        }

        return $property;
    }

    public function hotelPublicRoom(array $room): array
    {
        if ($this->siteContextService->currentLanguage() !== 'en') {
            return $room;
        }
        $d = $this->hotelDetails($room);
        if (! empty($d['name_en'])) {
            $room['name'] = $d['name_en'];
        }
        foreach (['beds', 'description', 'amenities'] as $key) {
            if (! empty($d[$key.'_en'])) {
                $d[$key] = $d[$key.'_en'];
            }
        }
        $room['details'] = json_encode($d, JSON_UNESCAPED_UNICODE);

        return $room;
    }

    public function hotelRoomFeatures(array $room, string $date = ''): string
    {
        $d = $this->hotelDetails($room);
        $viewData = [];
        $viewData['hotel-room-features'] = true;
        $photos = array_filter(array_map('trim', explode("\n", $d['photos'] ?? '')));
        if ($photos) {
            $viewData['hotel-room-photos'] = true;
            foreach ($photos as $photo) {
                $viewData['photo-rows1'][] = ['photo' => $photo ?? null, 'room' => $room ?? null];
            }
            $viewData['content'] = true;
        }
        foreach (['description', 'beds'] as $key) {
            if (! empty($d[$key])) {
                $viewData['key-rows2'][] = [
                    'siteContextService' => $this->siteContextService,
                    'd' => $d ?? null,
                    'key' => $key ?? null,
                ];
            }
        }
        if (! empty($d['area'])) {
            $viewData['content-3'] = ['d' => $d ?? null];
        }
        foreach (array_filter(explode(',', $d['amenities'] ?? '')) as $tag) {
            $viewData['tag-rows3'][] = ['tag' => $tag ?? null];
        }
        $viewData['content-4'] = [
            'hotelMealLabel' => $this->hotelMealLabel(...),
            'd' => $d ?? null,
            'room' => $room ?? null,
        ];
        if (! empty($d['child_fee'])) {
            $viewData['content-5'] = [
                'travelBookingService' => $this->travelBookingService,
                'd' => $d ?? null,
            ];
        }
        if (! empty($room['refundable']) && isset($d['cancel_days']) && $date) {
            $deadline = (new \DateTimeImmutable($date))->modify('-'.(int) $d['cancel_days'].' days')->format('Y-m-d');
            $viewData['content-6'] = ['deadline' => $deadline ?? null];
        }

        return $this->views->make(
            'shared.hotel-enhancements.hotel-room-features.content-7',
            ['bodySections' => $viewData ?? []]
        )->render();
    }

    public function initializeHotelEnhancements(): void
    {
        if (! $this->hotelsReadyService->hotelsReady()) {
            return;
        }
        // Older/partially migrated databases may contain hotel_properties but not
        // hotel_rooms yet. Do not let this request-time enhancement block the admin portal;
        // the hotel tab can then render its migration guidance instead.
        try {
            foreach (['hotel_properties', 'hotel_rooms'] as $table) {
                $columns = $this->connection->getSchemaBuilder()->getColumnListing($table);
                if (! in_array('details', $columns, true)) {
                    $this->connection->unprepared(
                        'ALTER TABLE '.$table
                            .' ADD COLUMN details TEXT DEFAULT NULL'
                    );
                }
            }
        } catch (QueryException $error) {
            if (in_array((string) $error->getCode(), ['42S02', '42S22'], true)) {
                return;
            }
            throw $error;
        }
        // The marker is informational only. The columns above are checked every
        // time so an interrupted older migration can repair itself safely.
        try {
            $this->connection->table('site_content')
                ->insertOrIgnore([
                    'content_key' => 'hotel_enhancements_v1',
                    'content_value' => '1',
                ]);
        } catch (QueryException $error) {
            if (! in_array((string) $error->getCode(), ['42S02', '42S22'], true)) {
                throw $error;
            }
        }
    }
}
