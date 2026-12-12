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
final class BookingCheckoutService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly AccountExtrasService $accountExtrasService,
        private readonly BaggageCheckoutService $baggageCheckoutService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly FlightMealsService $flightMealsService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightSelectionService $flightSelectionService,
        private readonly FlightsService $flightsService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly SiteContextService $siteContextService,
        private readonly PhoneNumberService $phoneNumberService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function showCancelBooking(): void
    {
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/');
        }
        $this->portalLayoutService->checkCsrf();
        $id = (int) ($this->request->post('id') ?? 0);
        $b = $this->travelBookingService->ownedBooking($id);
        if (! $b) {
            $this->response->setStatusCode(403);
            throw new HttpResponseException($this->response->setContent('غير مصرح'));
        }

        $q = $this->connection->table('bookings')
            ->where('id', $id)
            ->where('user_id', $this->session->get('portal.user_id'))
            ->where('status', 'pending_payment')
            ->update([
                'status' => 'cancelled',
                'cancel_reason' => 'customer_unpaid',
            ]);
        if ($q) {
            $this->bookingLifecycleService->bookingCancelledExtras($b);
        }
        $this->travelBookingService->redirect(
            $this->siteContextService->url('/confirmation', ['ref' => $b['reference_code']])
        );
    }

    public function showCheckout(): Response
    {
        if (! empty($this->flightPlansService->flightPlan((string) ($this->request->query('plan') ?? ''))['change_booking'])) {
            $this->travelBookingService->redirect(
                $this->siteContextService->url(
                    '/booking-change', [ 'plan' => $this->request->query('plan')]
                )
            );
        }
        $flightPlanToken = (string) ($this->request->query('plan') ?? '');
        $flightBookingPlan = $this->flightPlansService->flightPlan($flightPlanToken);
        $selectedFare = $this->flightsService->flightFareKey($this->request->query('fare') ?? 'light');
        $this->travelBookingService->requireUser();
        $o = $this->travelBookingService->offerFromUrl(
            (string) ($this->request->query('slug') ?? ''),
            $this->siteContextService->queryId('offers', 'id'),
        );
        $selectedDate = (string) ($this->request->query('date') ?? '');
        $selectedEnd = (string) ($this->request->query('end') ?? '');
        $selectedGuests = max(1, min(6, (int) ($this->request->query('guests') ?? 1)));
        $requestedGuestCount = filter_var($this->request->query('guests'), FILTER_VALIDATE_INT);
        $categoryCountsRequested = $this->request->query->has('adults')
            || $this->request->query->has('children')
            || $this->request->query->has('infants');
        $guestCountError = null;
        if ($o && $o['kind'] === 'flight'
            && (! $this->siteContextService->validDate($selectedDate)
                || $selectedDate < date('Y-m-d'))) {
            $this->travelBookingService->redirect(
                $this->siteContextService->url('/offer', [ 'id' => $o['id']])
            );
        }
        if ($o && $o['kind'] === 'flight'
            && $this->siteContextService->validDate($selectedDate)
            && $this->travelBookingService->remainingSeats($o, $selectedDate) === 0) {
            return $this->portalLayoutService->page(
                'المقاعد مكتملة',
                $this->views->make('site.booking-checkout.show-checkout.shell')
            );
        }
        if ($o && $o['kind'] === 'flight'
            && ! $this->travelBookingService->passportKeyReady()) {
            $this->response->setStatusCode(503);

            return $this->portalLayoutService->page(
                'إعداد ناقص',
                $this->views->make('site.booking-checkout.show-checkout.shell-2')
            );
        }
        if (! $o) {
            $this->response->setStatusCode(404);

            return $this->portalLayoutService->page(
                'غير موجود',
                $this->views->make('site.booking-checkout.show-checkout.shell-3')
            );
        }
        if ($o['kind'] === 'flight') {
            if (! $flightBookingPlan) {
                $flightPlanToken = $this->flightSelectionService->newFlightPlan(
                    [
                        'from' => $o['city_from'],
                        'to' => $o['city_to'],
                        'date' => $selectedDate,
                        'guests' => $selectedGuests,
                    ]
                );
                $flightBookingPlan = $this->flightPlansService->flightPlan($flightPlanToken);
                $flightBookingPlan['selected'] = [
                    [
                        'offer_id' => (int) $o['id'],
                        'date' => $selectedDate,
                        'fare' => $selectedFare,
                    ],
                ];
                $flightPlansValues = $this->session->get('portal.flight_plans', []);
                $flightPlansValues[$flightPlanToken] = $flightBookingPlan;
                $this->session->put('portal.flight_plans', $flightPlansValues);
            }
            if (count($flightBookingPlan['selected']) !== count($flightBookingPlan['routes'])) {
                $this->travelBookingService->redirect(
                    $this->siteContextService->url(
                        '/search', [
                            'kind' => 'flight',
                            'plan' => $flightPlanToken,
                            'step' => count($flightBookingPlan['selected']),
                        ]
                    )
                );
            }
            $first = $flightBookingPlan['selected'][0];
            if ($first['offer_id'] != (int) $o['id']) {
                $this->travelBookingService->redirect(
                    $this->siteContextService->url(
                        '/checkout', [
                            'id' => $first['offer_id'],
                            'date' => $first['date'],
                            'fare' => $first['fare'],
                            'plan' => $flightPlanToken,
                        ]
                    )
                );
            }
            $selectedDate = $first['date'];
            $selectedFare = $first['fare'];
            $plannedGuestCount = (int) ($flightBookingPlan['travelers']['adults'] ?? 1)
                + (int) ($flightBookingPlan['travelers']['children'] ?? 0)
                + (int) ($flightBookingPlan['travelers']['infants'] ?? 0);
            $requestedTravelers = null;
            if ($categoryCountsRequested) {
                $adults = filter_var($this->request->query('adults'), FILTER_VALIDATE_INT);
                $children = filter_var($this->request->query('children'), FILTER_VALIDATE_INT);
                $infants = filter_var($this->request->query('infants'), FILTER_VALIDATE_INT);
                if ($adults !== false && $children !== false && $infants !== false
                    && $adults >= 1 && $children >= 0 && $infants >= 0
                    && $adults + $children + $infants <= 6 && $infants <= $adults) {
                    $requestedTravelers = [
                        'adults' => $adults,
                        'children' => $children,
                        'infants' => $infants,
                    ];
                } else {
                    $guestCountError = app()->getLocale() === 'en'
                        ? 'Choose at least one adult. The total limit is six travelers, and each infant must travel with an adult.'
                        : 'اختر بالغًا واحدًا على الأقل. الحد الأقصى 6 مسافرين، ويجب أن يصاحب كل رضيع بالغ.';
                }
            } elseif ($requestedGuestCount !== false && $requestedGuestCount !== null
                && $requestedGuestCount >= 1 && $requestedGuestCount <= 6
                && $requestedGuestCount !== $plannedGuestCount) {
                // Keep older flight-result links compatible: the old total is treated as adults.
                $requestedTravelers = [
                    'adults' => $requestedGuestCount,
                    'children' => 0,
                    'infants' => 0,
                ];
            }
            if ($requestedTravelers !== null) {
                $hasCapacity = true;
                foreach ($flightBookingPlan['selected'] as $leg) {
                    $legOffer = $this->travelBookingService->offer((int) $leg['offer_id']);
                    $available = $legOffer
                        ? $this->travelBookingService->remainingSeats($legOffer, (string) $leg['date'])
                        : 0;
                    $seatCount = $requestedTravelers['adults'] + $requestedTravelers['children'];
                    if ($available !== null && $available < $seatCount) {
                        $hasCapacity = false;
                        break;
                    }
                }
                if ($hasCapacity) {
                    $cabin = $flightBookingPlan['travelers']['cabin'] ?? 'economy';
                    $flightBookingPlan['travelers'] = $requestedTravelers + ['cabin' => $cabin];
                    $flightPlansValues = $this->session->get('portal.flight_plans', []);
                    $flightPlansValues[$flightPlanToken] = $flightBookingPlan;
                    $this->session->put('portal.flight_plans', $flightPlansValues);
                } else {
                    $guestCountError = app()->getLocale() === 'en'
                        ? 'This flight does not have enough seats for that number of travelers.'
                        : 'المقاعد المتاحة على الرحلة لا تكفي للعدد الذي اخترته.';
                }
            }
            try {
                $this->flightPlansService->validateFlightPlan($flightBookingPlan);
            } catch (\DomainException $e) {
                if ($this->isExpiredFlightError($e)) {
                    $this->redirectToFlightSearch($flightBookingPlan);
                }
                throw $e;
            }
            $selectedGuests = $flightBookingPlan['travelers']['adults'] + $flightBookingPlan['travelers']['children'] + $flightBookingPlan['travelers']['infants'];
        }
        $errors = $this->session->get('portal.errors') ?? [];
        if ($guestCountError !== null) {
            $errors[] = $guestCountError;
        }
        $old = $this->session->get('portal.old') ?? [];
        $passengerOld = $this->session->get('portal.passenger_old') ?? [];
        $this->session->forget('portal.errors');
        $this->session->forget('portal.old');
        $this->session->forget('portal.passenger_old');
        $pageData = [];
        $pageData['shell-4'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'siteContextService' => $this->siteContextService,
            'o' => $o ?? null,
            'selectedFare' => $selectedFare ?? null,
            'flightPlanToken' => $flightPlanToken ?? null,
            'errors' => $errors ?? null,
            'old' => $old ?? null,
            'phoneCountries' => $this->phoneNumberService->countries(),
            'isEnglish' => app()->getLocale() === 'en',
            'selectedDate' => $selectedDate ?? null,
            'selectedEnd' => $selectedEnd ?? null,
            'selectedGuests' => $selectedGuests ?? 1,
            'flightBookingPlan' => $flightBookingPlan ?? [],
            'flightTravelers' => $flightBookingPlan['travelers'] ?? [],
        ];
        if ($o['kind'] === 'hotel') {
            for ($n = 1; $n <= 6; $n++) {
                $pageData['item-rows1'][] = [
                    'n' => $n,
                    'o' => $o,
                    'selectedGuests' => $selectedGuests,
                    'old' => $old,
                ];
            }
        }
        $pageData['muted'] = [
            'o' => $o ?? null,
            'isEnglish' => app()->getLocale() === 'en',
            'baggageCheckoutService' => $this->baggageCheckoutService,
            'flightBookingPlan' => $flightBookingPlan ?? null,
            'flightMealsService' => $this->flightMealsService,
            'bookingLifecycleService' => $this->bookingLifecycleService,
        ];
        if ($o['kind'] === 'flight') {
            $chosenFare = $this->flightsService->flightFares($o, $selectedDate)[$selectedFare];
            $pageData['strong'] = [
                'flightPlansService' => $this->flightPlansService,
                'flightBookingPlan' => $flightBookingPlan ?? null,
                'travelBookingService' => $this->travelBookingService,
                'isEnglish' => app()->getLocale() === 'en',
            ];
        }
        $pageData['muted-2'] = [
            'o' => $o ?? null,
            'travelBookingService' => $this->travelBookingService,
            'old' => $old ?? null,
            'selectedDate' => $selectedDate ?? null,
            'flightPlansService' => $this->flightPlansService,
            'selectedFare' => $selectedFare ?? null,
            'flightBookingPlan' => $flightBookingPlan ?? null,
            'passengerOld' => $passengerOld ?? null,
            'isEnglish' => app()->getLocale() === 'en',
        ];

        return $this->portalLayoutService->page(
            'بيانات الحجز',
            $this->views->make(
                'site.booking-checkout.show-checkout.page-markup',
                [
                    'sections' => $pageData ?? [],
                    'savedTravelerCheckout' => $this->accountExtrasService->savedTravelerCheckoutHtml(),
                ]
            )
        );
    }

    public function showCreate(): Response
    {
        if (! empty($this->flightPlansService->flightPlan((string) ($this->request->post('flight_plan') ?? ''))['change_booking'])) {
            throw new \DomainException('استخدم عرض تغيير الحجز لإتمام هذه العملية.');
        }
        $selectedFare = $this->flightsService->flightFareKey($this->request->post('fare') ?? 'light');
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/');
        }
        $u = $this->travelBookingService->requireUser();
        $this->portalLayoutService->checkCsrf();
        $o = $this->travelBookingService->offer((int) ($this->request->post('offer_id') ?? 0));
        if (! $o) {
            $this->travelBookingService->redirect('/');
        }
        $name = trim((string) ($this->request->post('contact_name') ?? ''));
        $email = trim((string) ($this->request->post('contact_email') ?? ''));
        $phoneCountry = strtoupper(trim((string) ($this->request->post('contact_phone_country') ?? 'SA')));
        $phoneLocal = trim((string) ($this->request->post('contact_phone_local') ?? ''));
        $phone = $this->phoneNumberService->normalize($phoneCountry, $phoneLocal);
        $date = (string) ($this->request->post('travel_date') ?? '');
        $end = (string) ($this->request->post('end_date') ?? '');
        $count = (int) ($this->request->post('guests') ?? 0);
        $errs = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errs[] = 'تحقق من الاسم';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errs[] = 'تحقق من البريد';
        }
        if ($phone === null) {
            $errs[] = app()->getLocale() === 'en'
                ? 'Enter a valid phone number for the selected country.'
                : 'أدخل رقم جوال صحيحًا ومكتملًا حسب الدولة المختارة.';
            $phone = '';
        }
        if (! $this->siteContextService->validDate($date) || $date < date('Y-m-d')) {
            $errs[] = 'تاريخ السفر غير صحيح';
        }
        if ($o['kind'] === 'hotel'
            && (! $this->siteContextService->validDate($end) || $end <= $date)) {
            $errs[] = 'تاريخ المغادرة غير صحيح';
        }
        if ($count < 1 || $count > 6) {
            $errs[] = 'عدد الضيوف غير صحيح';
        }
        $isFlight = $o['kind'] === 'flight';
        $flightPlanToken = (string) ($this->request->post('flight_plan') ?? '');
        $flightBookingPlan = $isFlight ? $this->flightPlansService->flightPlan($flightPlanToken) : null;
        if ($isFlight) {
            if (! $flightBookingPlan
                || count($flightBookingPlan['selected']) !== count($flightBookingPlan['routes'])
                || $flightBookingPlan['selected'][0]['offer_id'] !== (int) $o['id']) {
                $this->response->setStatusCode(422);

                return $this->portalLayoutService->page(
                    'أعد البحث',
                    $this->views->make('site.booking-checkout.show-create.shell')
                );
            }
            try {
                $this->flightPlansService->validateFlightPlan($flightBookingPlan);
            } catch (\DomainException $e) {
                if ($this->isExpiredFlightError($e)) {
                    $this->redirectToFlightSearch($flightBookingPlan);
                }
                throw $e;
            }
            try {
                $flightBookingPlan['meals'] = $this->flightMealsService->mealSelection(
                    $flightBookingPlan,
                    (array) ($this->request->post('flight_meals') ?? [])
                );
                $flightBookingPlan['extra_baggage'] = $this->pricingBaggageService->baggageSelection(
                    $flightBookingPlan,
                    (array) ($this->request->post('extra_baggage') ?? [])
                );
                $flightPlansValues = $this->session->get('portal.flight_plans', []);
                $flightPlansValues[$flightPlanToken] = $flightBookingPlan;
                $this->session->put('portal.flight_plans', $flightPlansValues);
            } catch (\DomainException $e) {
                $errs[] = $e->getMessage();
            }
            $selectedFare = $flightBookingPlan['selected'][0]['fare'];
            $date = $flightBookingPlan['selected'][0]['date'];
            $t = $flightBookingPlan['travelers'];
            if ($count !== $t['adults'] + $t['children'] + $t['infants']) {
                $errs[] = 'عدد المسافرين لا يطابق البحث.';
            }
        }
        $fields = $isFlight ? [
            'passenger_name',
            'nationality',
            'passport_issue_country',
            'birth_date',
            'passport_number',
            'passport_expiry',
        ] : ['passenger_name'];
        foreach ($fields as $field) {
            if (! is_array($this->request->post($field) ?? null)
                || count($this->request->post($field)) !== $count) {
                $errs[] = 'أكمل بيانات جميع المسافرين';
            }
        }
        if (! $errs) {
            for ($i = 0; $i < $count; $i++) {
                $guest = $this->request->post('passenger_name')[$i] ?? null;
                if (! is_string($guest) || mb_strlen(trim($guest)) < 2
                    || mb_strlen($guest) > 150) {
                    $errs[] = 'تحقق من اسم الضيف '.($i + 1);
                    break;
                }
                if (! $isFlight) {
                    continue;
                }
                $nationality = $this->request->post('nationality')[$i] ?? null;
                $issuer = $this->request->post('passport_issue_country')[$i] ?? null;
                $passport = $this->request->post('passport_number')[$i] ?? null;
                $birth = $this->request->post('birth_date')[$i] ?? null;
                $expiry = $this->request->post('passport_expiry')[$i] ?? null;
                if (! is_string($nationality) || mb_strlen(trim($nationality)) < 2
                    || mb_strlen($nationality) > 100) {
                    $errs[] = 'الجنسية غير مكتملة للمسافر '.($i + 1);
                    break;
                }
                if (! is_string($issuer)
                    || (! in_array($issuer, ['OTHER', 'USA', 'CHN'], true)
                        && ! preg_match('/^[A-Z]{3}$/D', $issuer))) {
                    $errs[] = 'اختر جهة إصدار الجواز للمسافر '.($i + 1);
                    break;
                }
                $formatIssuer = in_array($issuer, ['USA', 'CHN'], true) ? $issuer : 'OTHER';
                $passportError = is_string($passport)
                    ? $this->travelBookingService->passportFormatError($passport, $formatIssuer)
                    : 'رقم الجواز غير مكتمل.';
                if ($passportError !== null) {
                    $errs[] = 'المسافر '.($i + 1).': '.$passportError;
                    break;
                }
                if (! is_string($birth) || ! $this->siteContextService->validDate($birth)
                    || $birth > date('Y-m-d')) {
                    $errs[] = 'تاريخ الميلاد غير صحيح للمسافر '.($i + 1);
                    break;
                }
                if (! is_string($expiry) || ! $this->siteContextService->validDate($expiry)) {
                    $errs[] = 'تاريخ انتهاء الجواز غير صحيح للمسافر '
                        .($i + 1);
                    break;
                }
                if ($isFlight && $this->siteContextService->validDate($birth)) {
                    $age = (new \DateTimeImmutable($birth))->diff(new \DateTimeImmutable($date))->y;
                    $category = $i < $t['adults'] ? 'adult' : ($i < $t['adults'] + $t['children'] ? 'child' :
                        'infant');
                    if ($category === 'adult' && $age < 12
                        || $category === 'child' && ($age < 2 || $age >= 12)
                        || $category === 'infant' && $age >= 2) {
                        $errs[] = 'العمر لا يطابق فئة المسافر '.($i + 1);
                        break;
                    }
                }
                if ($expiry <= ($isFlight ? $flightBookingPlan['selected'][count($flightBookingPlan['selected'])
                    - 1]['date'] : $date)) {
                    $errs[] = 'جواز المسافر '.($i + 1)
                        .' ينتهي قبل تاريخ السفر أو في يومه.';
                    break;
                }
            }
        }
        if ($errs) {
            $this->session->put('portal.errors', $errs);
            $this->session->put('portal.old', [
                'contact_name' => $name,
                'contact_email' => $email,
                'contact_phone' => $phone,
                'contact_phone_local' => $phoneLocal,
                'contact_phone_country' => $phoneCountry,
                'travel_date' => $date,
                'end_date' => $end,
                'guests' => $count,
            ]);
            $this->session->put('portal.passenger_old', []);
            for ($j = 0; $j < min(6, max(0, $count)); $j++) {
                $this->session->push('portal.passenger_old', [
                    'passenger_name' => is_string($this->request->post('passenger_name')[$j] ?? null) ? $this->request->post('passenger_name')[$j] : '',
                    'nationality' => is_string($this->request->post('nationality')[$j] ?? null) ? $this->request->post('nationality')[$j] : '',
                    'passport_issue_country' => is_string($this->request->post('passport_issue_country')[$j] ??
                        null) ? $this->request->post('passport_issue_country')[$j] : 'OTHER',
                    'birth_date' => is_string($this->request->post('birth_date')[$j] ?? null) ? $this->request->post('birth_date')[$j] : '',
                    'passport_expiry' => is_string($this->request->post('passport_expiry')[$j] ?? null) ? $this->request->post('passport_expiry')[$j] : '',
                ]);
            }
            $this->travelBookingService->redirect(
                $this->siteContextService->url(
                    '/checkout', [
                        'id' => $o['id'],
                        'date' => $date,
                        'fare' => $selectedFare,
                        'guests' => $count,
                        'plan' => $flightPlanToken,
                    ]
                )
            );
        }
        if ($isFlight) {
            try {
                $this->flightPlansService->validateFlightPlan($flightBookingPlan);
            } catch (\DomainException $e) {
                if ($this->isExpiredFlightError($e)) {
                    $this->redirectToFlightSearch($flightBookingPlan);
                }
                throw $e;
            }
        }
        $total = $isFlight ? $this->flightPlansService->flightPlanTotal($flightBookingPlan) : (float) $o['price'] * $count * $this->travelBookingService->nights($o, $date, $end);
        $snapshot = $isFlight ? $this->flightPlansService->flightSnapshot($flightBookingPlan) : null;
        $ref = 'WJ-'.strtoupper(bin2hex(random_bytes(5)));
        $connection = $this->connection;
        $connection->beginTransaction();
        try {
            if ($isFlight) {
                $seats = $t['adults'] + $t['children'];
                $locks = array_unique(array_column($flightBookingPlan['selected'], 'offer_id'));
                sort($locks, SORT_NUMERIC);
                foreach ($locks as $lock) {

                    $q = $connection->table('offers')
                        ->select('id')
                        ->where('id', $lock)
                        ->where('kind', 'flight')
                        ->where('active', 1)
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    if (! (array_values($q->first(null, []))[0] ?? false)) {
                        throw new \DomainException('أحد عروض الرحلة لم يعد متاحًا.');
                    }
                }
                $requirements = [];
                foreach ($flightBookingPlan['selected'] as $leg) {
                    $key = $leg['offer_id'].'|'.$leg['date'];
                    $requirements[$key] = ($requirements[$key] ?? 0) + $seats;
                }
                foreach ($requirements as $key => $needed) {
                    [$oid, $day] = explode('|', $key);
                    $current = $this->travelBookingService->offer((int) $oid);
                    if (($this->travelBookingService->remainingSeats($current, $day) ?? 0) < $needed) {
                        throw new \DomainException('المقاعد المتبقية لا تكفي لجميع مسارات هذا الحجز.');
                    }
                }
                $this->flightPlansService->validateFlightPlan($flightBookingPlan);
                $flightBookingPlan['meals'] = $this->flightMealsService->mealSelection(
                    $flightBookingPlan,
                    (array) ($this->request->post('flight_meals') ?? [])
                );
                $snapshot = $this->flightPlansService->flightSnapshot($flightBookingPlan);
                $total = $this->flightPlansService->flightPlanTotal($flightBookingPlan);
            }

            $id = (int) $connection->table('bookings')
                ->insertGetId([
                    'reference_code' => $ref,
                    'user_id' => $u['id'],
                    'offer_id' => $o['id'],
                    'contact_name' => $name,
                    'contact_email' => $email,
                    'contact_phone' => $phone,
                    'travel_date' => $date,
                    'end_date' => $o['kind'] === 'hotel' ? $end : ($isFlight && count($snapshot['legs']) > 1 ?
                        $snapshot['legs'][count($snapshot['legs']) - 1]['date'] : null),
                    'guests' => $count,
                    'total' => $total,
                    'flight_details' => $snapshot ? json_encode($snapshot, JSON_UNESCAPED_UNICODE |
                        JSON_THROW_ON_ERROR) : null,
                ]);
            if ($isFlight) {

                foreach ($snapshot['legs'] as $leg) {
                    $q = $connection->table('booking_flight_legs')
                        ->insert([
                            'booking_id' => $id,
                            'offer_id' => $leg['offer_id'],
                            'travel_date' => $leg['date'],
                            'fare_key' => $leg['fare_key'],
                            'unit_price' => $leg['unit_price'],
                            'seat_count' => $seats,
                        ]);
                }
            }

            for ($i = 0; $i < $count; $i++) {
                $q = $connection->table('passengers')
                    ->insert([
                        'booking_id' => $id,
                        'full_name' => trim($this->request->post('passenger_name')[$i]),
                        'nationality' => $isFlight ? trim($this->request->post('nationality')[$i]) : null,
                        'birth_date' => $isFlight ? $this->request->post('birth_date')[$i] : null,
                        'passport_encrypted' => $isFlight ? $this->travelBookingService->encryptPassport(
                            $this->travelBookingService->normalizePassport($this->request->post('passport_number')[$i])
                        ) : null,
                        'passport_expiry' => $isFlight ? $this->request->post('passport_expiry')[$i] : null,
                    ]);
            }

            $q = $connection->table('payments')
                ->insert([
                    'booking_id' => $id,
                    'amount' => $total,
                ]);
            $this->bookingLifecycleService->registerBookingHold($id);
            $connection->commit();
            if ($isFlight) {
                $flightPlansValues = $this->session->get('portal.flight_plans', []);
                unset($flightPlansValues[$flightPlanToken]);
                $this->session->put('portal.flight_plans', $flightPlansValues);
            }
        } catch (\DomainException $e) {
            $connection->rollBack();

            if ($isFlight && $this->isExpiredFlightError($e)) {
                $this->redirectToFlightSearch($flightBookingPlan);
            }

            return $this->portalLayoutService->page(
                'المقاعد غير متاحة',
                $this->views->make('site.booking-checkout.show-create.shell-2', ['e' => $e ?? null])
            );
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $connection->rollBack();
            error_log((string) $e);
            $this->response->setStatusCode(500);
            $local = in_array(
                $this->request->server('REMOTE_ADDR') ?? '',
                ['127.0.0.1', '::1'],
                true
            );
            $detail = $local ? $this->views->make('site.booking-checkout.show-create.error', ['e' => $e ??
                null]) : '';

            return $this->portalLayoutService->page(
                'خطأ',
                $this->views->make(
                    'site.booking-checkout.show-create.shell-3',
                    ['detail' => $detail ?? null]
                )
            );
        }
        $this->travelBookingService->redirect(
            $this->siteContextService->url('/payment', ['ref' => $ref])
        );

        return $this->response;
    }

    private function isExpiredFlightError(\DomainException $e): bool
    {
        return str_contains($e->getMessage(), 'انتهى')
            || str_contains($e->getMessage(), 'أصبح في الماضي')
            || str_contains($e->getMessage(), 'لم يعد متاحًا')
            || str_contains($e->getMessage(), 'لا تعمل الرحلة');
    }

    private function redirectToFlightSearch(array $plan): never
    {
        $routes = $plan['routes'] ?? [];
        $first = $routes[0] ?? [];
        $query = [
            'kind' => 'flight',
            'from' => (string) ($first['from'] ?? ''),
            'to' => (string) ($first['to'] ?? ''),
            'date' => (string) ($first['date'] ?? date('Y-m-d')),
            'guests' => max(1, (int) ($plan['travelers']['adults'] ?? 1)
                + (int) ($plan['travelers']['children'] ?? 0)
                + (int) ($plan['travelers']['infants'] ?? 0)),
        ];
        if (($plan['trip'] ?? '') === 'return' && isset($routes[1])) {
            $query['trip'] = 'return';
            $query['return_date'] = $routes[1]['date'];
        } elseif (($plan['trip'] ?? '') === 'multi') {
            $query['trip'] = 'multi';
            $query['leg_from'] = array_column($routes, 'from');
            $query['leg_to'] = array_column($routes, 'to');
            $query['leg_date'] = array_column($routes, 'date');
        }
        $message = $this->siteContextService->currentLanguage() === 'en'
            ? 'This flight is no longer available. Choose another flight.'
            : 'الرحلة لم تعد متاحة. اختر رحلة أخرى.';
        $this->siteContextService->flash($message, 'error');
        $this->travelBookingService->redirect($this->siteContextService->url('/search', $query));
    }
}
