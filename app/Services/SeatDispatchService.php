<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class SeatDispatchService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly TravelSeatsService $travelSeatsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function seats(): Response
    {
        $u = $this->travelBookingService->requireUser();
        $id = (int) ($this->request->post('id') ?? 0)
            ?: $this->siteContextService->queryId('bookings', 'id');
        $b = $this->travelBookingService->ownedBooking($id);
        if (! $b || $b['kind'] !== 'flight' || ! $this->bookingLifecycleService->bookingIsConfirmed($b)
            || $b['travel_date'] < date('Y-m-d')) {
            throw new \DomainException('اختيار المقاعد غير متاح لهذا الطلب.');
        }
        $snap = json_decode($b['flight_details'], true);
        $seated = (int) $snap['travelers']['adults'] + (int) $snap['travelers']['children'];

        $q = $this->connection->table('passengers')
            ->select('full_name')
            ->where('booking_id', $id)
            ->orderByRaw('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $people = $q->map(static fn (array $row) => array_values($row)[0])->all();
        if ($this->request->method() === 'POST') {
            $this->portalLayoutService->checkCsrf();
            $connection = $this->connection;
            $connection->beginTransaction();
            try {

                $q = $connection->table('bookings')
                    ->select('status')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                if (! in_array((array_values($q->first(null, []))[0] ?? ''), ['paid', 'paid_demo', 'company_credit'], true)) {
                    throw new \DomainException('حالة الطلب تغيرت.');
                }
                $ids = array_unique(array_column($snap['legs'], 'offer_id'));
                sort($ids, SORT_NUMERIC);
                foreach ($ids as $oid) {

                    $q = $connection->table('offers')
                        ->select('id')
                        ->where('id', $oid)
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                }
                $connection->table('booking_seats')
                    ->where('booking_id', $id)
                    ->delete();

                foreach ($snap['legs'] as $i => $leg) {
                    $segments = max(1, count($leg['segments'] ?? []));
                    $options = $this->travelSeatsService->seatOptions(
                        $this->travelBookingService->offer((int) $leg['offer_id']),
                        $leg['date']
                    );
                    for ($s = 0; $s < $segments; $s++) {
                        for ($p = 0; $p < $seated; $p++) {
                            $code = (string) ($this->request->post('seats')[$i][$s][$p] ?? '');
                            if (! in_array($code, $options, true)) {
                                throw new \DomainException('اختر مقعدًا صحيحًا لكل مسافر في كل مرحلة.');
                            }
                            $insert = $connection->table('booking_seats')
                                ->insert([
                                    'booking_id' => $id,
                                    'offer_id' => $leg['offer_id'],
                                    'travel_date' => $leg['date'],
                                    'segment_index' => $s,
                                    'passenger_index' => $p,
                                    'seat_code' => $code,
                                ]);
                        }
                    }
                }
                $this->bookingLifecycleService->bookingEvent($id, 'seats_selected', 'تم حفظ المقاعد المختارة');
                $connection->commit();
                $this->siteContextService->flash('تم حفظ المقاعد.');
                $this->travelBookingService->redirect('/confirmation?id='.$id);
            } catch (\Throwable $e) {
                if ($e instanceof HttpResponseException) {
                    throw $e;
                }
                if ($connection->transactionLevel()) {
                    $connection->rollBack();
                }
                if ($e instanceof QueryException && ($e->errorInfo[1] ?? 0) === 1062) {
                    throw new \DomainException('أحد المقاعد محجوز. اختر مقعدًا آخر.');
                }
                throw $e;
            }
        }
        $viewData = [];
        $viewData['shell'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'id' => $id ?? null,
        ];
        foreach ($snap['legs'] as $i => $leg) {
            $legViewIndex1 = ($legViewIndex1 ?? -1) + 1;
            $segments = $leg['segments'] ?: [[]];

            $q = $this->connection->table('booking_seats')
                ->select('segment_index', 'seat_code', 'booking_id', 'passenger_index')
                ->where('offer_id', $leg['offer_id'])
                ->where('travel_date', $leg['date'])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $taken = [];
            $own = [];
            foreach ($q->all() as $seat) {
                if ((int) $seat['booking_id'] === $id) {
                    $own[$seat['segment_index']][$seat['passenger_index']] = $seat['seat_code'];
                } else {
                    $taken[$seat['segment_index']][$seat['seat_code']] = true;
                }
            }
            foreach ($segments as $s => $segment) {
                $segmentViewIndex2 = ($segmentViewIndex2 ?? -1) + 1;
                $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['box'] = [
                    'leg' => $leg ?? null,
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    's' => $s ?? null,
                ];
                $options = $this->travelSeatsService->seatOptions(
                    $this->travelBookingService->offer((int) $leg['offer_id']),
                    $leg['date']
                );
                foreach ($options as $code) {
                    $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['code-rows3'][]
                        = [
                            'taken' => $taken ?? null,
                            's' => $s ?? null,
                            'code' => $code ?? null,
                        ];
                }
                $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['form-grid'] = true;
                for ($p = 0; $p < $seated; $p++) {
                    $itemViewIndex4 = ($itemViewIndex4 ?? -1) + 1;
                    $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['item-rows4'][$itemViewIndex4]['label'] = [
                            'people' => $people ?? null,
                            'p' => $p ?? null,
                            'i' => $i ?? null,
                            's' => $s ?? null,
                            'bookingLifecycleService' => $this->bookingLifecycleService,
                        ];
                    foreach ($options as $code) {
                        if (! isset($taken[$s][$code])) {
                            $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['item-rows4'][$itemViewIndex4]['code-rows5'][] = [
                                    'own' => $own ?? null,
                                    's' => $s ?? null,
                                    'p' => $p ?? null,
                                    'code' => $code ?? null,
                                ];
                        }
                    }
                    $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['item-rows4'][$itemViewIndex4]['content'] = true;
                }
                $viewData['leg-rows1'][$legViewIndex1]['segment-rows2'][$segmentViewIndex2]['content-2'] = true;
            }
        }
        $viewData['btn'] = ['bookingLifecycleService' => $this->bookingLifecycleService];

        return $this->portalLayoutService->page($this->bookingLifecycleService->text('travel.seats'), $this->views
            ->make(
                'site.seat-dispatch.seat-dispatch.html',
                ['sections' => $viewData ?? []],
            ));
    }
}
