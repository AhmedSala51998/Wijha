<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class BookingChangeDispatchService
{
    public function __construct(
        private readonly Session $session,
        private readonly AccountUiService $accountUiService,
        private readonly BaggageCheckoutService $baggageCheckoutService,
        private readonly BookingChangeService $bookingChangeService,
        private readonly BookingServicesHtmlService $bookingServicesHtmlService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightMealsService $flightMealsService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightsService $flightsService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function bookingChange(): Response
    {
        $this->travelBookingService->requireUser();
        $token = (string) ($this->request->query('plan') ?? $this->request->post('plan') ?? '');
        $plan = $token !== '' ? $this->flightPlansService->flightPlan($token) : null;
        $id = $plan['change_booking'] ?? ((int) ($this->request->post('id') ?? 0)
            ?: $this->siteContextService->queryId('bookings', 'id'));
        $b = $this->bookingChangeService->changeableFlight((int) $id);
        if ($this->request->method() === 'POST') {
            $this->portalLayoutService->checkCsrf();
            if (! $plan) {
                throw new \DomainException('انتهت جلسة البحث. اختر البدائل مجددًا.');
            }
            $plan['extra_baggage'] = $this->pricingBaggageService->baggageSelection($plan, (array) ($this->request->post('extra_baggage') ?? []));
            $plan['meals'] = $this->flightMealsService->mealSelection($plan, (array) ($this->request->post('flight_meals') ?? []));
            $flightPlansValues = $this->session->get('portal.flight_plans', []);
            $flightPlansValues[$token] = $plan;
            $this->session->put('portal.flight_plans', $flightPlansValues);
            $this->bookingServicesHtmlService->requestBookingService(
                (int) $id,
                'change',
                [
                    'date' => $plan['selected'][0]['date'],
                    'reason' => $this->request->post('reason') ?? '',
                    'replacement_plan' => $plan,
                ]
            );
            $flightPlansValues = $this->session->get('portal.flight_plans', []);
            unset($flightPlansValues[$token]);
            $this->session->put('portal.flight_plans', $flightPlansValues);
            $this->siteContextService->flash(
                $this->bookingLifecycleService->text(
                    'travel.your_change_quote_is_ready_review_the_itinerary_and_price_before_accepting'
                )
            );
            $this->travelBookingService->redirect(
                $this->siteContextService->url('/confirmation', ['ref' => $b['reference_code']])
            );
        }
        $title = $this->bookingLifecycleService->text('travel.change_flight_and_route');
        $viewData = [];
        $viewData['muted'] = [
            'accountUiService' => $this->accountUiService,
            'title' => $title ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
        ];
        if ($plan && count($plan['selected']) === count($plan['routes'])) {
            $quote = $this->bookingChangeService->replacementQuote($b, $plan);
            $viewData['booked-flight-summary'] = ['value' => $this->flightPlansService->bookedFlightSummary(
                ['flight_details' => json_encode($quote['snapshot'])])];
            $viewData['box'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'travelBookingService' => $this->travelBookingService,
                'b' => $b ?? null,
                'quote' => $quote ?? null,
                'siteContextService' => $this->siteContextService,
                'token' => $token ?? null,
                'baggageCheckoutService' => $this->baggageCheckoutService,
                'plan' => $plan ?? null,
                'flightMealsService' => $this->flightMealsService,
            ];
        } else {
            $snap = json_decode($b['flight_details'], true);
            $first = $snap['legs'][0];
            $flightControlInput = array_merge(
                $snap['travelers'],
                [
                    'trip' => $snap['trip'],
                    'from' => $first['from'],
                    'to' => $first['to'],
                    'date' => $first['date'],
                    'return_date' => $snap['legs'][1]['date'] ?? '',
                    'leg_from' => [],
                    'leg_to' => [],
                    'leg_date' => [],
                ]
            );
            if ($snap['trip'] === 'multi') {
                foreach (array_slice($snap['legs'], 1) as $leg) {
                    $flightControlInput['leg_from'][] = $leg['from'];
                    $flightControlInput['leg_to'][] = $leg['to'];
                    $flightControlInput['leg_date'][] = $leg['date'];
                }
            }
            $pageData = [];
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
            $controls = $this->views->make(
                'site.booking-change-dispatch.booking-change-dispatch.page-markup',
                ['sections' => $pageData ?? []],
            );
            $viewData['box-2'] = ['id' => $id ?? null, 'controls' => $controls ?? null];
        }

        return $this->portalLayoutService->page($title, $this->views->make(
            'site.booking-change-dispatch.booking-change-dispatch.html',
            [
                'sections' => $viewData ?? [],
            ]
        ));
    }
}
