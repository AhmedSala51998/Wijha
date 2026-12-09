<?php

namespace App\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

final class AdminWriteService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly AddDemoConnectionsService $addDemoConnectionsService,
        private readonly AdminBankReconciliationService $adminBankReconciliationService,
        private readonly AdminChangeStatusService $adminChangeStatusService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightConnectionsService $flightConnectionsService,
        private readonly FlightMealsService $flightMealsService,
        private readonly FlightsService $flightsService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly CatalogTranslations $translations,
    ) {}

    public function preview(): void
    {
        $this->adminToolsService->adminRequire('accounting');
        $this->response->headers->set('Content-Type', 'application/json; charset=utf-8');
        try {
            $rec = $this->adminBankReconciliationService->accountingBankRecGet(
                $this->connection,
                (int) ($this->request->post('reconciliation_id') ?? 0)
            );
            if ($rec['reconciliation_status'] !== 'draft') {
                throw new \DomainException('لا يمكن معاينة كشف لتسوية مكتملة.');
            }
            $upload = $this->request->file('statement_csv');
            $parsed = $this->adminBankReconciliationService->accountingBankRecUploadedStatement(
                $upload instanceof UploadedFile ? $upload : null
            );
            if (! $parsed) {
                throw new \DomainException('اختر ملف CSV أو XLSX أولًا.');
            }
            foreach ($parsed as $line) {
                if ($line[0] < $rec['period_start'] || $line[0] > $rec['period_end']) {
                    throw new \DomainException('التاريخ '.$line[0].' خارج فترة التسوية.');
                }
            }
            $this->response->setContent(json_encode(
                [
                    'ok' => true,
                    'name' => $upload->getClientOriginalName(),
                    'size' => (int) $upload->getSize(),
                    'count' => count($parsed),
                    'rows' => array_slice($parsed, 0, 10),
                ],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            ));
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $this->response->setStatusCode(422);
            $this->response->setContent(json_encode(
                [
                    'ok' => false,
                    'message' => $e instanceof \DomainException ? $e->getMessage() :
                        'تعذر قراءة الملف. تحقق من صيغته ثم أعد المحاولة.',
                ],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            ));
        }
        throw new HttpResponseException($this->response);
    }

    public function offer(): void
    {
        if ((($this->request->post('demo_connections') ?? null) !== null)) {
            $this->adminToolsService->adminRequire('pricing');
            $this->siteContextService->flash(
                'تمت إضافة '
                    .$this->addDemoConnectionsService->addDemoConnections()
                    .' رحلات توقف تجريبية.'
            );
            $this->travelBookingService->redirect('/admin/offers');
        }

        $id = (int) ($this->request->post('id') ?? 0);
        $kind = (string) ($this->request->post('kind') ?? '');
        $title = trim((string) ($this->request->post('title') ?? ''));
        $from = trim((string) ($this->request->post('city_from') ?? ''));
        $to = trim((string) ($this->request->post('city_to') ?? ''));
        $description = trim((string) ($this->request->post('description') ?? ''));
        $image = trim((string) ($this->request->post('image_url') ?? ''));
        $price = (float) ($this->request->post('price') ?? 0);
        $aircraft = trim((string) ($this->request->post('aircraft_label') ?? ''));
        $capacity = (int) ($this->request->post('seat_capacity') ?? 0);
        $active = (($this->request->post('active') ?? null) !== null) ? 1 : 0;
        if (! in_array($kind, ['flight', 'hotel'], true) || mb_strlen($title) < 2
            || mb_strlen($title) > 160
            || mb_strlen($to) < 2
            || mb_strlen($to) > 100
            || $kind === 'flight' && mb_strlen($from) < 2
            || mb_strlen($from) > 100
            || mb_strlen($description) < 5
            || strlen($description) > 5000
            || ! filter_var($image, FILTER_VALIDATE_URL)
            || ! str_starts_with($image, 'https://')
            || strlen($image) > 500
            || $price <= 0
            || $price > 10000000
            || $kind === 'flight'
                && ($capacity < 1 || $capacity > 900 || mb_strlen($aircraft) > 100)) {
            $this->siteContextService->flash('تحقق من بيانات العرض والرابط والسعر.');
            $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='.$id :
                ''));
        }
        $details = null;
        if ($kind === 'flight') {
            $airline = (string) ($this->request->post('airline') ?? '');
            $departure = (string) ($this->request->post('departure') ?? '');
            $scheduleType = (string) ($this->request->post('schedule_type') ?? '');
            $scheduleDate = (string) ($this->request->post('schedule_date') ?? '');
            $scheduleStart = (string) ($this->request->post('schedule_start_date') ?? '');
            $scheduleEnd = (string) ($this->request->post('schedule_end_date') ?? '');
            $scheduleWeekdays = array_values(array_unique(array_filter(
                array_map('intval', (array) $this->request->post('schedule_weekdays', [])),
                static fn (int $day): bool => $day >= 1 && $day <= 7,
            )));
            $duration = (int) ($this->request->post('duration_minutes') ?? 0);
            $stops = (int) ($this->request->post('stops') ?? 0);
            $layover = (int) ($this->request->post('layover_minutes') ?? 0);
            $number = trim((string) ($this->request->post('flight_number') ?? ''));
            $stop = strtoupper((string) ($this->request->post('stop_airport') ?? 'RUH'));
            if (! isset($this->flightsService->flightAirlines()[$airline])
                || ! preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $departure)
                || $duration < 15
                || $duration > 1800
                || $stops < 0
                || $stops > 2
                || $layover < 0
                || $layover > ((($this->request->post('segments_present') ?? null) !== null) ? 2880 : 1440)
                || ! preg_match('/^[A-Z]{3}$/', $stop)
                || mb_strlen($number) > 20
                || ! in_array($scheduleType, ['single', 'recurring'], true)
                || $scheduleType === 'single'
                    && (! $this->siteContextService->validDate($scheduleDate)
                        || $scheduleDate < date('Y-m-d'))
                || $scheduleType === 'recurring'
                    && ((! $this->siteContextService->validDate($scheduleStart)
                            || $scheduleStart < date('Y-m-d'))
                        || ! $this->siteContextService->validDate($scheduleEnd)
                        || $scheduleEnd < $scheduleStart
                        || ! $scheduleWeekdays)) {
                $this->siteContextService->flash('راجع شركة الطيران والتوقيت والمدة وجدول التشغيل والتاريخ.');
                $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='.$id :
                    ''));
            }
            $meta = [
                'airline' => $airline,
                'departure' => $departure,
                'duration_minutes' => $duration,
                'stops' => $stops,
                'layover_minutes' => $stops ? $layover : 0,
                'flight_number' => $number,
                'stop_airport' => $stop,
                'fares' => [],
                'schedule' => $scheduleType === 'single'
                    ? ['type' => 'single', 'date' => $scheduleDate]
                    : [
                        'type' => 'recurring',
                        'start_date' => $scheduleStart ?: null,
                        'end_date' => $scheduleEnd ?: null,
                        'weekdays' => $scheduleWeekdays,
                    ],
            ];
            $stored = $id ? $this->connection->table('offers')->where('id', $id)->value('flight_details') : null;
            $oldFares = json_decode($stored ?? '', true)['fares'] ?? [];
            foreach (['light', 'standard', 'value', 'flex'] as $key) {
                $fare = $this->request->post('fares')[$key] ?? [];
                foreach (['name', 'cancel', 'change', 'seat'] as $field) {
                    $value = trim((string) ($fare[$field] ?? ''));
                    if ($value === '' || mb_strlen($value) > 180) {
                        $this->siteContextService->flash('أكمل سياسات جميع فئات التذاكر.');
                        $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='
                            .$id : ''));
                    }
                    $meta['fares'][$key][$field] = $value;
                    $meta['fares'][$key][$field.'_en'] = $this->translations->forWrite(
                        $value,
                        $fare[$field.'_en'] ?? null,
                        $oldFares[$key][$field] ?? null,
                        $oldFares[$key][$field.'_en'] ?? null,
                    );
                }
                foreach (['extra' => 100000, 'cabin_bag' => 100, 'checked_bag' => 100] as $field => $max) {
                    $value = $field === 'extra' ? (float) ($fare[$field] ?? -1) : (int) ($fare[$field]
                        ?? -1);
                    if ($value < 0 || $value > $max) {
                        $this->siteContextService->flash('راجع أسعار الفئات والأوزان.');
                        $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='
                            .$id : ''));
                    }
                    $meta['fares'][$key][$field] = $value;
                }
            }
            $logo = trim((string) ($this->request->post('airline_logo') ?? ''));
            if ($logo !== '') {
                if (! filter_var($logo, FILTER_VALIDATE_URL)
                    || ! str_starts_with($logo, 'https://')
                    || strlen($logo) > 500) {
                    $this->siteContextService->flash('شعار شركة الطيران يحتاج رابط HTTPS صحيح.');
                    $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='.
                        $id : ''));
                }
                $meta['logo_url'] = $logo;
            }
            foreach (['from', 'to'] as $side) {
                $code = strtoupper(trim((string) ($this->request->post($side.'_airport_code') ??
                    '')));
                $airportName = trim((string) ($this->request->post($side.'_airport_name') ?? ''));
                $zone = (string) ($this->request->post($side.'_airport_zone') ?? '');
                if ($code !== '') {
                    if (! preg_match('/^[A-Z]{3}$/', $code) || mb_strlen($airportName) < 2
                        || mb_strlen($airportName) > 120
                        || ! in_array($zone, \DateTimeZone::listIdentifiers(), true)) {
                        $this->siteContextService->flash('راجع رمز المطار واسمه ومنطقته الزمنية.');
                        $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='
                            .$id : ''));
                    }
                    $meta[$side.'_airport'] = [$code, $airportName, $zone];
                }
                $terminalName = trim((string) ($this->request->post($side.'_terminal_name') ?? ''));
                $terminalNumber = trim((string) ($this->request->post($side.'_terminal_number') ?? ''));
                if (mb_strlen($terminalName) > 120 || mb_strlen($terminalNumber) > 30) {
                    $this->siteContextService->flash('اسم الصالة أو رقمها أطول من الحد المسموح.');
                    $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='.$id : ''));
                }
                $meta[$side.'_terminal_name'] = $terminalName;
                $meta[$side.'_terminal_number'] = $terminalNumber;
            }
            if ((($this->request->post('segments_present') ?? null) !== null)) {
                try {
                    $meta['segments'] = $this->flightConnectionsService->adminFlightSegments($meta,
                        $this->request->post());
                    $meta['duration_minutes'] = array_sum(array_column($meta['segments'],
                        'duration_minutes'));
                    $meta['layover_minutes'] = array_sum(array_column($meta['segments'],
                        'layover_minutes'));
                    $meta['airline'] = $meta['segments'][0]['airline'];
                    $meta['flight_number'] = $meta['segments'][0]['flight_number'];
                } catch (\DomainException $e) {
                    $this->siteContextService->flash($e->getMessage());
                    $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='.
                        $id : ''));
                }
            }
            if ($id) {
                $previousMeta = json_decode(
                    (string) ($this->travelBookingService->offer($id)['flight_details'] ?? ''),
                    true
                );
                if (isset($previousMeta['demo_key'])) {
                    $meta['demo_key'] = $previousMeta['demo_key'];
                }
            }
            try {
                $oldMeals = json_decode(
                    (string) ($id ? $this->travelBookingService->offer($id)['flight_details'] ?? '' :
                        '{}'),
                    true
                );
                $meta['meals'] = $this->flightMealsService->adminFlightMeals($this->request->post(),
                    $oldMeals['meals'] ?? []);
                foreach ($meta['meals'] as $meal) {
                    if ($meal['segment'] > $stops) {
                        throw new \DomainException('مرحلة الوجبة تتجاوز مراحل الرحلة.');
                    }
                }
                foreach (['light', 'standard', 'value', 'flex'] as $fareKey) {
                    $policy = trim(
                        (string) ($this->request->post('fares')[$fareKey]['meal_policy'] ?? $oldMeals['fares'][$fareKey]['meal_policy'] ??
                            'تفاصيل الوجبات غير محددة لهذه الفئة.')
                    );
                    if (mb_strlen($policy) > 160) {
                        throw new \DomainException('سياسة الوجبات طويلة.');
                    }
                    $meta['fares'][$fareKey]['meal_policy'] = $policy;
                    $en = trim(
                        (string) ($this->request->post('fares')[$fareKey]['meal_policy_en'] ?? $oldMeals['fares'][$fareKey]['meal_policy_en'] ?? '')
                    );
                    if (mb_strlen($en) > 160) {
                        throw new \DomainException('سياسة الوجبات الإنجليزية طويلة.');
                    }
                    $meta['fares'][$fareKey]['meal_policy_en'] = $en;
                }
            } catch (\DomainException $e) {
                $this->siteContextService->flash($e->getMessage());
                $this->travelBookingService->redirect('/admin/offers'.($id ? '&edit='.$id :
                    ''));
            }
            $details = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        if ($id && $kind === 'flight') {

            $q = $this->connection->query()
                ->fromRaw('(SELECT SUM(l.seat_count) used_seats FROM booking_flight_legs l JOIN '
.'bookings b ON b.id=l.booking_id WHERE l.offer_id=? AND '
.'(b.status IN (\'paid\',\'paid_demo\',\'company_credit\') OR '
.'(b.status=\'pending_payment\' AND (b.hold_expires_at IS NULL OR '
.'b.hold_expires_at>NOW()))) GROUP BY l.travel_date) by_date', [$id])
                ->selectRaw('COALESCE(MAX(used_seats),0)')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ($capacity < (int) (array_values($q->first(null, []))[0] ?? false)) {
                $this->siteContextService->flash('السعة الجديدة أقل من المقاعد المحجوزة حاليًا.');
                $this->travelBookingService->redirect('/admin/offers?edit='.$id);
            }
        }
        $previous = $id ? (array) $this->connection->table('offers')->find($id) : [];
        $english = [];
        foreach ([
            'title' => $title,
            'description' => $description,
            'city_from' => $kind === 'flight' ? $from : null,
            'city_to' => $to,
            'aircraft_label' => $kind === 'flight' ? $aircraft ?: 'رحلة تجريبية' : null,
        ] as $field => $source) {
            $column = $field.'_en';
            $english[$column] = $source ? $this->translations->forWrite(
                $source,
                $this->request->post($column),
                $previous[$field] ?? null,
                $previous[$column] ?? null,
            ) : null;
        }

        if ($id) {

            $q = $this->connection->table('offers')
                ->where('id', $id)
                ->update([
                    'kind' => $kind,
                    'title' => $title,
                    'city_from' => $kind === 'flight' ? $from : null,
                    'city_to' => $to,
                    'description' => $description,
                    'image_url' => $image,
                    'price' => $price,
                    'aircraft_label' => $kind === 'flight' ? $aircraft ?: 'رحلة تجريبية' : null,
                    'seat_capacity' => $kind === 'flight' ? $capacity : null,
                    'active' => $active,
                    'flight_details' => $details,
                    ...$english,
                ]);
        } else {

            $savedOfferId = (int) $this->connection->table('offers')
                ->insertGetId([
                    'kind' => $kind,
                    'title' => $title,
                    'city_from' => $kind === 'flight' ? $from : null,
                    'city_to' => $to,
                    'description' => $description,
                    'image_url' => $image,
                    'price' => $price,
                    'aircraft_label' => $kind === 'flight' ? $aircraft ?: 'رحلة تجريبية' : null,
                    'seat_capacity' => $kind === 'flight' ? $capacity : null,
                    'active' => $active,
                    'flight_details' => $details,
                    ...$english,
                ]);
        }
        $this->adminToolsService->adminAudit(
            'offer',
            (string) ($id ?: $savedOfferId),
            'حفظ العرض'
        );
        $this->siteContextService->flash('تم حفظ العرض.');
        $this->travelBookingService->redirect('/admin/offers');

    }

    public function booking(): void
    {
        try {
            $this->adminChangeStatusService->adminChangeStatus(
                (int) ($this->request->post('id') ?? 0),
                (string) ($this->request->post('status') ?? '')
            );
            $this->siteContextService->flash('تم تحديث حالة الطلب وسجل الدفع.');
        } catch (\DomainException $e) {
            $this->siteContextService->flash($e->getMessage());
        }
        $this->travelBookingService->redirect('/admin/bookings');
    }
}
