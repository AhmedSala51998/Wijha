<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class BookingServicesHtmlService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly BookingChangeService $bookingChangeService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightPlansService $flightPlansService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly TravelHotelsService $travelHotelsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function bookingServicesHtml(array $b): string
    {
        $id = (int) $b['id'];
        $viewData = [];
        $viewData['box'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        if ($b['status'] === 'pending_payment') {
            $viewData['content'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'b' => $b ?? null,
            ];
        }
        if ($b['cancel_reason'] === 'hold_expired') {
            $viewData['content-2'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        }
        if ($this->bookingLifecycleService->bookingServiceEligible($b)) {
            $viewData['btn'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'id' => $id ?? null,
                'b' => $b ?? null,
            ];
            if ($b['kind'] === 'flight') {
                $viewData['btn-2'] = [
                    'id' => $id ?? null,
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                ];
                $viewData['btn-3'] = [
                    'id' => $id ?? null,
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                ];
            }
        }
        if ($b['kind'] === 'hotel' && $this->bookingLifecycleService->bookingIsConfirmed($b)
            && $b['end_date'] < date('Y-m-d')) {
            $viewData['btn-4'] = [
                'id' => $id ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
            ];
        }

        $q = $this->connection->table('booking_services')
            ->where('booking_id', $id)
            ->orderByRaw('id DESC')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        foreach ($q->all() as $r) {
            $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
            $payload = json_decode($r['payload'], true) ?: [];
            $difference = max(
                0,
                (float) $r['quoted_total'] - (float) ($payload['previous_total'] ?? $b['total'])
            );
            $viewData['r-rows1'][$rViewIndex1]['note'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'r' => $r ?? null,
                'travelBookingService' => $this->travelBookingService,
                'difference' => $difference ?? null,
            ];
            if (trim((string) ($r['staff_note'] ?? '')) !== '') {
                $viewData['r-rows1'][$rViewIndex1]['booking-service-staff-note'] = ['r' => $r ?? null];
            }
            if (! empty($payload['replacement_plan'])) {
                $viewData['r-rows1'][$rViewIndex1]['booking-service-previous-total'] = [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'travelBookingService' => $this->travelBookingService,
                    'payload' => $payload ?? null,
                    'b' => $b ?? null,
                ];
                $viewData['r-rows1'][$rViewIndex1]['change-proposal'] = [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'flightPlansService' => $this->flightPlansService,
                    'payload' => $payload ?? null,
                ];
            }
            if ($r['status'] === 'quoted') {
                $viewData['r-rows1'][$rViewIndex1]['btn-5'] = [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'r' => $r ?? null,
                ];
            }
            if (in_array($r['status'], ['quoted', 'accepted'], true)) {
                $viewData['r-rows1'][$rViewIndex1]['btn-6'] = [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'r' => $r ?? null,
                ];
            }
            $viewData['r-rows1'][$rViewIndex1]['content-3'] = true;
        }

        $q = $this->connection->table('booking_events')
            ->select('event_key', 'details', 'created_at')
            ->where('booking_id', $id)
            ->orderByRaw('id DESC')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $events = $q->all();
        if ($events) {
            $viewData['booking-event-list'] = true;
            foreach ($events as $event) {
                $label = $this->siteContextService->currentLanguage() === 'en' ? str_replace('_', ' ', $event['event_key']) : $event['details'];
                $viewData['event-rows2'][] = ['event' => $event ?? null, 'label' => $label ?? null];
            }
            $viewData['content-4'] = true;
        }
        $viewData['booking-action-button'] = [
            'id' => $id ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
        ];

        return $this->views->make(
            'site.booking-services-html.booking-services-html.content-5',
            ['bodySections' => $viewData ?? []]
        )->render();
    }

    public function decideBookingService(int $requestId, bool $approve, string $note): void
    {
        $connection = $this->connection;
        $connection->unprepared('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $connection->beginTransaction();
        try {

            $q = $connection->table('booking_services')
                ->where('id', $requestId)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $r = $q->first(null, false);
            if (! $r || $r['status'] !== 'accepted') {
                throw new \DomainException('الطلب غير قابل للتنفيذ.');
            }

            $q = $connection->table('bookings as b')
                ->join('offers as o', 'o.id', '=', 'b.offer_id')
                ->selectRaw('b.*,o.kind')
                ->where('b.id', $r['booking_id'])
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $b = $q->first(null, false);
            if (! $b || ! $this->bookingLifecycleService->bookingIsConfirmed($b)) {
                throw new \DomainException('حالة الحجز تغيرت.');
            }
            if ($approve) {
                if (! $this->bookingLifecycleService->bookingServiceEligible($b)) {
                    throw new \DomainException('بدأت الرحلة أو لم يعد الحجز متاحًا لهذه الخدمة.');
                }
                $old = json_decode($r['payload'], true);
                $snapshot = json_decode($b['flight_details'], true);
                $offerIds = $b['kind'] === 'flight' ? array_unique(array_column($snapshot['legs'], 'offer_id'))
                    : [$b['offer_id']];
                if (! empty($old['replacement_plan'])) {
                    $offerIds = array_unique(
                        array_merge(
                            $offerIds,
                            array_column($old['replacement_plan']['selected'], 'offer_id')
                        )
                    );
                }
                sort($offerIds, SORT_NUMERIC);
                foreach ($offerIds as $oid) {

                    $q = $connection->table('offers')
                        ->select('id')
                        ->where('id', $oid)
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                }
                if ($b['kind'] === 'hotel') {

                    $q = $connection->table('hotel_reservations')
                        ->select('room_id')
                        ->where('booking_id', $b['id'])
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $roomIds = $q->map(static fn (array $row) => array_values($row)[0])->all();
                    if (isset($snapshot['hotel_rooms'])) {
                        $roomIds = array_column($snapshot['hotel_rooms'], 'room_id');
                    }
                    sort($roomIds, SORT_NUMERIC);
                    foreach ($roomIds as $rid) {

                        $q = $connection->table('hotel_rooms')
                            ->select('id')
                            ->where('id', $rid)
                            ->lockForUpdate()
                            ->get()
                            ->map(static fn (object $row): array => (array) $row);
                    }
                }
                $quote = $this->serviceQuote(
                    $b,
                    $r['service_type'],
                    $old['date'],
                    $old['end'] ?? '',
                    $old['replacement_plan'] ?? null
                );
                if (abs($quote['total'] - (float) $r['quoted_total']) > 0.01
                    || abs($quote['refund'] - (float) $r['refund_amount']) > 0.01
                    || $r['service_type'] === 'change'
                        && json_encode($quote['snapshot']) !== json_encode($old['snapshot'])) {
                    throw new \DomainException(
                        ('تغير السعر أو جدول الرحلة أو السياسة. ارفض الطلب ليطلب العميل '
                            .'عرضًا جديدًا.')
                    );
                }
                if ($r['service_type'] === 'cancel') {
                    $connection->table('bookings')
                        ->where('id', $b['id'])
                        ->update([
                            'status' => 'cancelled',
                            'cancel_reason' => 'service_request',
                        ]);
                    $this->bookingLifecycleService->bookingCancelledExtras($b);
                } else {
                    if ($b['kind'] === 'flight') {
                        $needed = [];
                        $seats = $quote['snapshot']['travelers']['adults'] + $quote['snapshot']['travelers']['children'];
                        foreach ($quote['snapshot']['legs'] as $leg) {
                            $key = $leg['offer_id'].'|'.$leg['date'];
                            $needed[$key] = ($needed[$key] ?? 0) + $seats;
                        }
                        foreach ($needed as $key => $n) {
                            [$oid, $day] = explode('|', $key);

                            $q = $connection->table('booking_flight_legs')
                                ->selectRaw('COALESCE(SUM(seat_count),0)')
                                ->where('booking_id', $b['id'])
                                ->where('offer_id', $oid)
                                ->where('travel_date', $day)
                                ->get()
                                ->map(static fn (object $row): array => (array) $row);
                            $own = (int) (array_values($q->first(null, []))[0] ?? false);
                            if ($this->travelBookingService->remainingSeats($this->travelBookingService->offer((int) $oid), $day) + $own < $n) {
                                throw new \DomainException('المقاعد لا تكفي.');
                            }
                        }
                        $connection->table('booking_flight_legs')
                            ->where('booking_id', $b['id'])
                            ->delete();

                        foreach ($quote['snapshot']['legs'] as $leg) {
                            $q = $connection->table('booking_flight_legs')
                                ->insert([
                                    'booking_id' => $b['id'],
                                    'offer_id' => $leg['offer_id'],
                                    'travel_date' => $leg['date'],
                                    'fare_key' => $leg['fare_key'],
                                    'unit_price' => $leg['unit_price'],
                                    'seat_count' => $seats,
                                ]);
                        }
                    }
                    $connection->table('bookings')
                        ->where('id', $b['id'])
                        ->update([
                            'offer_id' => $quote['snapshot']['legs'][0]['offer_id'] ?? $b['offer_id'],
                            'travel_date' => $quote['date'],
                            'end_date' => $quote['end'],
                            'total' => $quote['total'],
                            'original_total' => $quote['total'],
                            'flight_details' => json_encode($quote['snapshot'], JSON_UNESCAPED_UNICODE |
                                JSON_THROW_ON_ERROR),
                        ]);
                    $connection->table('payments')
                        ->where('booking_id', $b['id'])
                        ->update([
                            'amount' => $quote['total'],
                        ]);
                    $connection->table('booking_seats')
                        ->where('booking_id', $b['id'])
                        ->delete();
                    $this->bookingLifecycleService->bookingPaidExtras((int) $b['id']);
                    $this->bookingLifecycleService->queueNotice(
                        $b,
                        'changed-'.$r['id'],
                        'تم تعديل الحجز | Booking changed',
                        ('تم تنفيذ تغيير الحجز بعد موافقتك. | Your accepted booking '
                            .'change has been applied.')
                    );
                }
            }
            $status = $approve ? 'completed_demo' : 'rejected';
            $connection->table('booking_services')
                ->where('id', $requestId)
                ->update([
                    'status' => $status,
                    'staff_note' => $note,
                    'updated_at' => $connection->raw('NOW()'),
                ]);
            $this->bookingLifecycleService->bookingEvent(
                (int) $b['id'],
                'service_'.$status,
                'طلب الخدمة رقم '.$requestId.' — '.$status
            );
            $connection->commit();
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

    public function requestBookingService(int $id, string $type, array $input): void
    {
        $b = $this->travelBookingService->ownedBooking($id);
        if (! $b || ! $this->bookingLifecycleService->bookingIsConfirmed($b)
            || $b['travel_date'] < date('Y-m-d')) {
            throw new \DomainException('الحجز غير متاح لهذه الخدمة.');
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 1000) {
            throw new \DomainException('اكتب سبب الطلب.');
        }
        $connection = $this->connection;
        $connection->beginTransaction();
        try {

            $q = $connection->table('bookings')
                ->where('id', $id)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $locked = $q->first(null, false);
            if (! $locked || ! $this->bookingLifecycleService->bookingIsConfirmed($locked)) {
                throw new \DomainException('حالة الحجز تغيرت.');
            }
            $b = array_merge($b, $locked);
            if (! $this->bookingLifecycleService->bookingServiceEligible($b)) {
                throw new \DomainException('بدأت الرحلة أو لم يعد الحجز متاحًا لهذه الخدمة.');
            }

            $q = $connection->table('booking_services')
                ->select('id')
                ->where('booking_id', $id)
                ->whereRaw('status IN (\'quoted\',\'requested\',\'accepted\')')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('لديك طلب مفتوح لهذا الحجز.');
            }
            $quote = $this->serviceQuote(
                $b,
                $type,
                (string) ($input['date'] ?? ''),
                (string) ($input['end'] ?? ''),
                $input['replacement_plan'] ?? null
            );
            $quote['reason'] = $reason;
            $quote['previous_total'] = (float) $b['total'];
            $quote['previous_snapshot'] = json_decode($b['flight_details'], true) ?: [];
            $connection->table('booking_services')
                ->insert([
                    'booking_id' => $id,
                    'user_id' => $b['user_id'],
                    'service_type' => $type,
                    'status' => 'quoted',
                    'payload' => json_encode($quote, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'quoted_total' => $quote['total'],
                    'fee' => $quote['fee'],
                    'refund_amount' => $quote['refund'],
                ]);
            $this->bookingLifecycleService->bookingEvent($id, 'service_quoted', 'تم تقديم عرض خدمة الحجز');
            $connection->commit();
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

    public function serviceQuote(
        array $b,
        string $type,
        string $date = '',
        string $end = '',
        ?array $replacement = null,
    ): array {
        if ($replacement !== null) {
            if ($type !== 'change' || $b['kind'] !== 'flight') {
                throw new \DomainException('طلب تغيير غير صحيح.');
            }

            return $this->bookingChangeService->replacementQuote($b, $replacement);
        }
        $snapshot = json_decode($b['flight_details'] ?? '', true) ?: [];
        $fee = $type === 'cancel' ? round(
            (float) $b['total'] * $this->bookingLifecycleService->serviceSetting('cancel_fee_percent') / 100,
            2
        ) : $this->bookingLifecycleService->serviceSetting('change_fee');
        if ($type === 'cancel') {
            if ($b['kind'] === 'hotel') {
                $hotels = $snapshot['hotel_rooms'] ?? [$snapshot['hotel'] ?? []];
                foreach ($hotels as $hotel) {
                    if (empty($hotel['refundable'])) {
                        throw new \DomainException('الغرفة غير قابلة للاسترداد وفق السياسة.');
                    }
                    $days = (int) ($hotel['room_details']['cancel_days'] ?? 0);
                    if (date('Y-m-d') <= (new \DateTimeImmutable($b['travel_date']))->modify('-'.$days.
                        ' days')->format('Y-m-d')) {
                        $fee = 0;
                    }
                }
            }
            if ($b['kind'] === 'flight') {
                $weight = array_sum(array_column($snapshot['legs'], 'unit_price'));
                $refund = 0;
                foreach ($snapshot['legs'] as $leg) {
                    $refund += (float) $b['total'] * ($weight > 0 ? $leg['unit_price'] / $weight : 1 / count($snapshot['legs'])) * $this->bookingLifecycleService->serviceSetting('fare_'.$leg['fare_key'].'_refund_percent') / 100;
                }
                $fee = max($fee, round((float) $b['total'] - $refund, 2));
            }

            return [
                'total' => (float) $b['total'],
                'fee' => $fee,
                'refund' => max(0, (float) $b['total'] - $fee),
                'date' => $b['travel_date'],
                'end' => $b['end_date'],
                'snapshot' => $snapshot,
            ];
        }
        if ($type !== 'change' || ! $this->siteContextService->validDate($date)
            || $date < date('Y-m-d')) {
            throw new \DomainException('حدد تاريخًا جديدًا صحيحًا.');
        }
        $shift = (int) (new \DateTimeImmutable($b['travel_date']))->diff(new \DateTimeImmutable($date))->format('%r%a');
        if ($b['kind'] === 'flight') {
            $plan = [
                'trip' => $snapshot['trip'],
                'travelers' => $snapshot['travelers'],
                'selected' => [],
                'routes' => [],
                'extra_baggage' => [],
            ];
            foreach ($snapshot['legs'] as $n => $leg) {
                $day = (new \DateTimeImmutable($leg['date']))->modify(($shift >= 0 ? '+' : '').$shift.
                    ' days')->format('Y-m-d');
                $plan['selected'][] = [
                    'offer_id' => $leg['offer_id'],
                    'date' => $day,
                    'fare' => $leg['fare_key'],
                ];
                $plan['routes'][] = ['date' => $day];
                $plan['extra_baggage'][$n] = $leg['extra_baggage'] ?? [];
                $plan['meals'][$n] = $leg['meals'] ?? [];
            }
            $this->flightPlansService->validateFlightPlan($plan);
            $this->bookingChangeService->validateChangedPassengers($b, $plan);
            $new = $this->flightPlansService->flightSnapshot($plan);
            $total = $this->flightPlansService->flightPlanTotal($plan);
            $end = count($new['legs']) > 1 ? $new['legs'][count($new['legs']) - 1]['date'] : null;
        } else {
            if (! $this->siteContextService->validDate($end) || $end <= $date) {
                throw new \DomainException('راجع تاريخ المغادرة.');
            }
            if (isset($snapshot['mixed_stay'], $snapshot['mixed_types'])) {
                $stay = $snapshot['mixed_stay'];
                $stay['date'] = $date;
                $stay['end'] = $end;
                $stay['nights'] = (int) (new \DateTimeImmutable($date))->diff(new \DateTimeImmutable($end))
                    ->days;
                $new = $this->travelHotelsService->mixedHotelQuote(
                    (int) $b['offer_id'],
                    $stay,
                    $snapshot['mixed_types'],
                    (int) $b['id']
                );
                $total = $new['total'];
            } else {
                $hotels = $snapshot['hotel_rooms'] ?? [$snapshot['hotel']];
                $newRooms = [];
                $total = 0;
                foreach ($hotels as $hotel) {
                    $stay = $hotel['stay'];
                    $stay['date'] = $date;
                    $stay['end'] = $end;
                    $stay['nights'] = (int) (new \DateTimeImmutable($date))->diff(new \DateTimeImmutable($end))
                        ->days;
                    $room = $this->hotelsService->hotelRoom((int) $hotel['room_id']);
                    if (! $room) {
                        throw new \DomainException('الغرفة غير متاحة.');
                    }
                    $quote = $this->hotelsService->hotelQuote($room, $stay, (int) $b['id']);
                    if (! $quote['available']) {
                        throw new \DomainException('مخزون الغرف غير كافٍ.');
                    }
                    $part = $this->hotelsService->hotelSnapshot($room, $stay, $quote);
                    $newRooms[] = $part['hotel'];
                    $total += $quote['total'];
                }
                $new = count($newRooms) > 1 ? ['hotel_rooms' => $newRooms, 'hotel' => $newRooms[0]] : ['hotel' => $newRooms[0]];
            }
        }

        return [
            'total' => round($total + $fee, 2),
            'fee' => $fee,
            'refund' => max(0, round((float) $b['total'] - $total - $fee, 2)),
            'date' => $date,
            'end' => $end,
            'snapshot' => $new,
        ];
    }

    public function services(): Response
    {
        $this->travelBookingService->redirect('/my');

        return $this->response;
    }

    public function requestService(): Response
    {
        return $this->processServiceRequest(function (array $user): void {
            $this->requestBookingService(
                (int) ($this->request->post('id') ?? 0),
                (string) ($this->request->post('type') ?? ''),
                $this->request->post()
            );
        });
    }

    public function acceptService(): Response
    {
        return $this->processServiceRequest(function (array $user): void {
            $id = (int) ($this->request->post('id') ?? 0);
            $updated = $this->connection->table('booking_services')
                ->where('id', $id)
                ->where('user_id', $user['id'])
                ->where('status', 'quoted')
                ->update([
                    'status' => 'accepted',
                    'updated_at' => $this->connection->raw('NOW()'),
                ]);
            if (! $updated) {
                throw new \DomainException('الطلب غير متاح.');
            }
        });
    }

    public function withdrawService(): Response
    {
        return $this->processServiceRequest(function (array $user): void {
            $id = (int) ($this->request->post('id') ?? 0);
            $updated = $this->connection->table('booking_services')
                ->where('id', $id)
                ->where('user_id', $user['id'])
                ->whereRaw('status IN (\'quoted\',\'accepted\')')
                ->update([
                    'status' => 'withdrawn',
                    'updated_at' => $this->connection->raw('NOW()'),
                ]);
            if (! $updated) {
                throw new \DomainException('الطلب غير قابل للسحب.');
            }
        });
    }

    private function processServiceRequest(callable $operation): Response
    {
        $user = $this->travelBookingService->requireUser();
        try {
            if ($this->request->method() === 'POST') {
                $this->portalLayoutService->checkCsrf();
                $operation($user);
                $this->siteContextService->flash('تم حفظ الطلب. راجع العرض وحالته في تفاصيل الحجز.');
                $this->travelBookingService->redirect('/my');
            }
        } catch (\DomainException $error) {
            $this->response->setStatusCode(422);

            return $this->portalLayoutService->page(
                'خدمات الحجز',
                $this->views->make(
                    'site.booking-services-html.travel-services-dispatch.shell',
                    [
                        'e' => $error,
                        'bookingLifecycleService' => $this->bookingLifecycleService,
                    ]
                )
            );
        }

        $this->travelBookingService->redirect('/my');

        return $this->response;
    }

}
