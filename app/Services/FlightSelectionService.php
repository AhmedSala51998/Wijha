<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class FlightSelectionService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly BookingChangeService $bookingChangeService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightsService $flightsService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function flightSelection(): Response
    {
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/search?kind=flight');
        }
        $this->portalLayoutService->checkCsrf();
        $token = (string) ($this->request->post('plan') ?? '');
        $p = $this->flightPlansService->flightPlan($token);
        $step = (int) ($this->request->post('step') ?? 0);
        $o = $this->travelBookingService->offer((int) ($this->request->post('offer_id') ?? 0));
        if (! $p || $step < 0 || $step >= count($p['routes'])
            || $step > count($p['selected'])
            || ! $o
            || $o['kind'] !== 'flight') {
            $this->response->setStatusCode(422);

            return $this->portalLayoutService->page(
                'اختيار غير صالح',
                $this->views->make('site.flight-selection.flight-selection.shell')
            );
        }
        $r = $p['routes'][$step];
        $selectedInfo = $this->flightInfoService->flightInfo($o, $r['date']);
        foreach (['from' => 'city_from', 'to' => 'city_to'] as $field => $col) {
            if ($r[$field] !== '' && mb_stripos($o[$col], $r[$field]) === false
                && strcasecmp($selectedInfo[$field][0], $r[$field]) !== 0) {
                $this->response->setStatusCode(422);
                throw new HttpResponseException($this->response->setContent('الرحلة لا تطابق المسار المختار.'));
            }
        }
        $fareKey = $this->flightsService->flightFareKey($this->request->post('fare') ?? 'light');
        $f = $this->flightInfoService->flightInfo($o, $r['date']);
        if ($step > 0) {
            $previous = $p['selected'][$step - 1];
            $prevFlight = $this->flightInfoService->flightInfo(
                $this->travelBookingService->offer((int) $previous['offer_id']),
                $previous['date']
            );
            if ($f['departure'] <= $prevFlight['arrival']) {
                throw new \DomainException('موعد الرحلة التالية يجب أن يكون بعد وصول الرحلة السابقة.');
            }
        }
        $p['selected'] = array_slice($p['selected'], 0, $step);
        $p['selected'][] = [
            'offer_id' => (int) $o['id'],
            'date' => $r['date'],
            'fare' => $this->flightsService->flightFareKey($this->request->post('fare') ?? 'light'),
        ];
        $this->flightPlansService->validateFlightPlan($p, false);
        $flightPlansValues = $this->session->get('portal.flight_plans', []);
        $flightPlansValues[$token] = $p;
        $this->session->put('portal.flight_plans', $flightPlansValues);
        if (count($p['selected']) < count($p['routes'])) {
            $this->travelBookingService->redirect(
                $this->siteContextService->url(
                    '/search', [
                        'kind' => 'flight',
                        'plan' => $token,
                        'step' => $step + 1,
                    ]
                )
            );
        }
        if (! empty($p['change_booking'])) {
            $this->travelBookingService->redirect(
                $this->siteContextService->url('/booking-change', [ 'plan' => $token])
            );
        }
        $s = $p['selected'][0];
        $this->travelBookingService->redirect(
            $this->siteContextService->url(
                '/checkout', [
                    'id' => $s['offer_id'],
                    'date' => $s['date'],
                    'fare' => $s['fare'],
                    'guests' => array_sum(
                        array_intersect_key($p['travelers'], array_flip(['adults', 'children', 'infants']))
                    ),
                    'plan' => $token,
                ]
            )
        );

        return $this->response;
    }

    public function newFlightPlan(array $input): string
    {
        $routes = [];
        $type = in_array($input['trip'] ?? '', ['return', 'multi'], true) ? $input['trip'] : 'oneway';
        $date = (string) ($input['date'] ?? date('Y-m-d'));
        if (! $this->siteContextService->validDate($date) || $date < date('Y-m-d')) {
            throw new \DomainException('اختر تاريخ سفر صحيحًا.');
        }
        $from = trim((string) ($input['from'] ?? ''));
        $to = trim((string) ($input['to'] ?? ''));
        $routes[] = ['from' => $from, 'to' => $to, 'date' => $date];
        if ($type === 'return') {
            $end = (string) ($input['return_date'] ?? '');
            if (! $this->siteContextService->validDate($end) || $end < $date) {
                throw new \DomainException('اختر تاريخ العودة بعد المغادرة.');
            }
            $routes[] = ['from' => $to, 'to' => $from, 'date' => $end];
        }
        if ($type === 'multi') {
            foreach (array_slice((array) ($input['leg_from'] ?? []), 0, 3) as $n => $start) {
                $finish = trim((string) ($input['leg_to'][$n] ?? ''));
                $day = (string) ($input['leg_date'][$n] ?? '');
                if (! is_string($start) || trim($start) === '' || $finish === ''
                    || ! $this->siteContextService->validDate($day)
                    || $day < $routes[count($routes) - 1]['date']) {
                    throw new \DomainException('أكمل المدن والتواريخ المتتابعة لكل وجهات الرحلة.');
                }
                $routes[] = ['from' => trim($start), 'to' => $finish, 'date' => $day];
            }
            if (count($routes) < 2) {
                throw new \DomainException('أضف وجهة أخرى للرحلة متعددة الوجهات.');
            }
        }
        if ($type !== 'oneway' && ($from === '' || $to === '')) {
            throw new \DomainException('حدد مدينتي المغادرة والوصول.');
        }
        $plans = array_filter(
            $this->session->get('portal.flight_plans', []),
            static fn ($expiry): bool => ($expiry['expires'] ?? 0) >= time(),
        );
        if (count($plans) >= 20) {
            array_shift($plans);
        }
        $token = bin2hex(random_bytes(16));
        $plans[$token] = [
            'trip' => $type,
            'routes' => $routes,
            'travelers' => $this->flightPlansService->flightTravelers($input),
            'direct' => ! empty($input['direct']),
            'baggage' => ! empty($input['baggage']),
            'selected' => [],
            'expires' => time() + 7200,
        ];
        if (! empty($input['change_booking'])) {
            $this->bookingChangeService->bindChangePlan(
                $plans[$token],
                (int) $input['change_booking']
            );
        }

        $this->session->put('portal.flight_plans', $plans);

        return $token;
    }
}
