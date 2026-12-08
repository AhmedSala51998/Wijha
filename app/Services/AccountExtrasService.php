<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class AccountExtrasService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly Hasher $hasher,
        private readonly AccountUiService $accountUiService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly TravelAccountService $travelAccountService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly FlightPlansService $flightPlansService,
        private readonly FlightInfoService $flightInfoService,
        private readonly FlightScheduleService $flightScheduleService,
        private readonly HotelsService $hotelsService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    private function accountUser(): array
    {
        $user = $this->travelBookingService->requireUser();
        $this->response->headers->set('Cache-Control', 'private, no-store');

        return $user;
    }

    public function profileSettings(): Response
    {
        $u = $this->accountUser();
        if ($this->request->isMethod('post')) {
            $this->portalLayoutService->checkCsrf();
            $name = trim((string) ($this->request->post('name') ?? ''));
            $email = mb_strtolower(trim((string) ($this->request->post('email') ?? '')));
            $code = (string) ($this->request->post('currency') ?? 'SAR');
            if (mb_strlen($name) < 2 || mb_strlen($name) > 150
                || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 190) {
                throw new \DomainException('راجع الاسم والبريد.');
            }

            $q = $this->connection->table('users')
                ->select('password_hash')
                ->where('id', $u['id'])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $hash = (array_values($q->first(null, []))[0] ?? false);
            if (! $this->hasher->check((string) ($this->request->post('current_password') ?? ''), $hash)) {
                throw new \DomainException('أدخل كلمة المرور الحالية لحفظ التغييرات.');
            }
            $new = (string) ($this->request->post('new_password') ?? '');
            if ($new !== ''
                && (strlen($new) < 12 || strlen($new) > 72 || str_contains($new, "\x00")
                    || ! hash_equals($new, (string) ($this->request->post('confirm') ?? '')))) {
                throw new \DomainException('راجع كلمة المرور الجديدة وتأكيدها.');
            }
            $newHash = $new !== '' ? $this->hasher->make($new) : $hash;
            try {
                $this->connection->table('users')
                    ->where('id', $u['id'])
                    ->update([
                        'name' => $name,
                        'email' => $email,
                        'password_hash' => $newHash,
                    ]);
            } catch (QueryException $e) {
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    throw new \DomainException('البريد مستخدم بالفعل.');
                }
                throw $e;
            }
            $this->session->put('portal.auth_fingerprint', hash('sha256', $newHash));

            $q = $this->connection->table('currency_rates')
                ->select('code')
                ->where('code', $code)
                ->where('active', 1)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $this->session->put('portal.currency', (array_values($q->first(null, []))[0] ?? false) ?: 'SAR');
            $this->connection->table('user_preferences')
                ->upsert([
                    'user_id' => $u['id'],
                    'currency_code' => $this->session->get('portal.currency'),
                ], ['user_id'], [
                    'currency_code',
                ]);
            $this->session->migrate(true);
            $this->siteContextService->flash('تم حفظ التغييرات.');
            $this->travelBookingService->redirect('/profile-settings');
        }

        $title = $this->bookingLifecycleService->serviceText('إعدادات الحساب', 'Account settings');
        $currencies = $this->connection->table('currency_rates')->where('active', 1)->get(['code', 'label']);

        return $this->portalLayoutService->page($title, $this->views->make('site.account.profile-settings', [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'user' => $u,
            'currencies' => $currencies,
            'currency' => $this->session->get('portal.currency', 'SAR'),
            'opening' => $this->accountUiService->accountShellOpen($title, 'profile_settings'),
            'message' => $this->siteContextService->takeFlash(),
        ]));
    }

    public function travelers(): Response
    {
        $u = $this->accountUser();
        if ($this->request->isMethod('post')) {
            $this->portalLayoutService->checkCsrf();
            $id = (int) $this->request->post('id', 0);
            $name = trim((string) ($this->request->post('full_name') ?? ''));
            $nation = trim((string) ($this->request->post('nationality') ?? ''));
            $birth = (string) ($this->request->post('birth_date') ?? '');
            $expiry = (string) ($this->request->post('passport_expiry') ?? '');
            $passport = $this->travelBookingService->normalizePassport((string) ($this->request->post('passport') ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 150
                || mb_strlen($nation) > 100
                || ! $this->siteContextService->validDate($birth)
                || $birth > date('Y-m-d')
                || ! $this->siteContextService->validDate($expiry)
                || $expiry <= date('Y-m-d')
                || ! preg_match('/^[A-Z0-9]{5,20}$/', $passport)) {
                throw new \DomainException('راجع بيانات المسافر والجواز والتواريخ.');
            }
            if ($id > 0) {

                $q = $this->connection->table('saved_travelers')
                    ->select('id')
                    ->where('id', $id)
                    ->where('user_id', $u['id'])
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                if (! (array_values($q->first(null, []))[0] ?? false)) {
                    throw new \DomainException('المسافر غير موجود.');
                }
                $this->connection->table('saved_travelers')
                    ->where('id', $id)
                    ->where('user_id', $u['id'])
                    ->update([
                        'full_name' => $name,
                        'nationality' => $nation,
                        'birth_date' => $birth,
                        'passport_encrypted' => $this->travelBookingService->encryptPassport($passport),
                        'passport_expiry' => $expiry,
                    ]);
            } else {
                $this->connection->table('saved_travelers')
                    ->insert([
                        'user_id' => $u['id'],
                        'full_name' => $name,
                        'nationality' => $nation,
                        'birth_date' => $birth,
                        'passport_encrypted' => $this->travelBookingService->encryptPassport($passport),
                        'passport_expiry' => $expiry,
                    ]);
            }
            $this->siteContextService->flash('تم حفظ التغييرات.');
            $this->travelBookingService->redirect('/travelers');
        }

        $title = $this->bookingLifecycleService->serviceText('المسافرون المحفوظون', 'Saved travelers');
        $edit = [];
        $travelerEditId = $this->siteContextService->queryId('saved_travelers', 'edit');
        if ($travelerEditId > 0) {

            $q = $this->connection->table('saved_travelers')
                ->where('id', $travelerEditId)
                ->where('user_id', $u['id'])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $edit = $q->first(null, false) ?: [];
            if ($edit) {
                $edit['passport'] = $this->travelBookingService->decryptPassport($edit['passport_encrypted']);
            }
        }
        $fields = [
            'full_name' => ['الاسم', 'Name', 'text'],
            'nationality' => ['الجنسية', 'Nationality', 'text'],
            'birth_date' => ['تاريخ الميلاد', 'Date of birth', 'date'],
            'passport' => ['رقم الجواز', 'Passport number', 'text'],
            'passport_expiry' => ['انتهاء الجواز', 'Passport expiry', 'date'],
                ];
        $travelers = $this->connection->table('saved_travelers')->where('user_id', $u['id'])
            ->orderByDesc('id')->get(['id', 'full_name', 'nationality', 'birth_date', 'passport_expiry']);

        return $this->portalLayoutService->page($title, $this->views->make('site.account.travelers', [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'fields' => $fields,
            'edit' => $edit,
            'travelers' => $travelers,
            'opening' => $this->accountUiService->accountShellOpen($title, 'travelers'),
            'message' => $this->siteContextService->takeFlash(),
        ]));
    }

    public function favorites(): Response
    {
        $u = $this->accountUser();
        if ($this->request->isMethod('post')) {
            $this->portalLayoutService->checkCsrf();
            $id = (int) $this->request->post('id', 0);
            if ($id < 1) {
                throw new \DomainException('العرض غير موجود.');
            }

            $favoriteQuery = $this->connection->table('user_favorites')
                ->where('user_id', $u['id'])
                ->where('offer_id', $id);
            $alreadySaved = (clone $favoriteQuery)->exists();
            if (! $alreadySaved && ! $this->travelBookingService->offer($id)) {
                throw new \DomainException('العرض غير موجود.');
            }
            if ($alreadySaved) {
                $favoriteQuery->delete();
            } else {
                $this->connection->table('user_favorites')
                    ->insert([
                        'user_id' => $u['id'],
                        'offer_id' => $id,
                    ]);
            }
            if (str_contains($this->request->server('HTTP_ACCEPT') ?? '', 'application/json')) {
                $this->response->headers->set('Content-Type', 'application/json; charset=UTF-8');
                $this->response->setContent(json_encode(
                    [
                        'saved' => ! $alreadySaved,
                        'message' => $this->bookingLifecycleService->serviceText(
                            ! $alreadySaved ? 'تم حفظ الرحلة في المفضلة.' : 'تمت إزالة الرحلة من المفضلة.',
                            ! $alreadySaved ? 'Flight saved to favorites.' :
                                'Flight removed from favorites.'
                        ),
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ));

                return $this->response;
            }
            $this->siteContextService->flash('تم حفظ التغييرات.');
            $this->travelBookingService->redirect('/favorites');
        }

        $title = $this->bookingLifecycleService->serviceText('المفضلة', 'Favorites');
        $favorites = $this->connection->table('user_favorites as f')
            ->leftJoin('offers as o', 'f.offer_id', '=', 'o.id')
            ->where('f.user_id', $u['id'])->orderByDesc('f.created_at')
            ->get(['o.*', 'f.offer_id as favorite_offer_id'])
            ->map(static fn (object $offer): array => (array) $offer);
        $favorites->transform(function (array $offer): array {
            $offerId = (int) ($offer['id'] ?? $offer['favorite_offer_id'] ?? 0);
            $offer['id'] = $offerId;
            $offer['favorite_missing'] = empty($offer['kind']);
            if ($offer['favorite_missing']) {
                $offer['kind'] = 'flight';
                $offer['title'] = 'رحلة لم تعد متاحة';
                $offer['title_en'] = 'Flight no longer available';
                $offer['description'] = '';
                $offer['description_en'] = '';
                $offer['price'] = 0;
                $offer['active'] = 0;
            }
            $offer['unavailable_reason'] = '';
            if ((int) ($offer['active'] ?? 0) !== 1) {
                $offer['unavailable_reason'] = $this->bookingLifecycleService->serviceText(
                    'لم يعد هذا العرض متاحًا.', 'This offer is no longer available.'
                );
            }
            if (($offer['kind'] ?? '') === 'flight') {
                $meta = json_decode((string) ($offer['flight_details'] ?? ''), true) ?: [];
                $schedule = is_array($meta['schedule'] ?? null) ? $meta['schedule'] : [];
                $displayDate = $this->favoriteFlightDisplayDate($offer, $schedule);
                $offer['flight_schedule'] = $schedule;
                $offer['next_flight_date'] = $displayDate;
                $offer['flight_info'] = $offer['favorite_missing'] ? null : $this->flightInfoService->flightInfo(
                    $offer,
                    $displayDate ?? (string) ($schedule['date'] ?? $schedule['start_date'] ?? date('Y-m-d')),
                );
                if (! $offer['favorite_missing'] && $offer['unavailable_reason'] === '' && $displayDate === null) {
                    $offer['unavailable_reason'] = $this->bookingLifecycleService->serviceText(
                        'انتهت مواعيد تشغيل الرحلة أو لا توجد مواعيد قادمة.',
                        'The flight schedule has ended or has no upcoming departures.'
                    );
                }
            } elseif (($offer['kind'] ?? '') === 'hotel' && ! $offer['favorite_missing']) {
                $checkIn = (new \DateTimeImmutable(date('Y-m-d')))->modify('+1 day')->format('Y-m-d');
                $offer['hotel_alert_stay'] = $this->hotelsService->hotelQueryStay(
                    $this->hotelsService->hotelStay([
                        'date' => $checkIn,
                        'end' => (new \DateTimeImmutable($checkIn))->modify('+1 day')->format('Y-m-d'),
                        'rooms' => 1,
                        'adults' => 1,
                    ])
                );
            }
            $offer['is_unavailable'] = $offer['unavailable_reason'] !== '';

            return $offer;
        });

        return $this->portalLayoutService->page($title, $this->views->make('site.account.favorites', [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'favorites' => $favorites,
            'travelAccountService' => $this->travelAccountService,
            'travelBookingService' => $this->travelBookingService,
            'siteContextService' => $this->siteContextService,
            'opening' => $this->accountUiService->accountShellOpen($title, 'favorites'),
        ]));
    }

    public function alerts(): Response
    {
        $u = $this->accountUser();
        if ($this->request->isMethod('post')) {
            $this->portalLayoutService->checkCsrf();
            $oid = (int) ($this->request->post('offer_id') ?? 0);
            $date = (string) ($this->request->post('date') ?? '');
            $target = filter_var($this->request->post('target') ?? '', FILTER_VALIDATE_FLOAT);
            $offer = $this->travelBookingService->offer($oid);
            $hotelStayData = [];
            if ($offer && ($offer['kind'] ?? '') === 'hotel') {
                $hotelStay = $this->hotelsService->hotelStay($this->request->post());
                $hotelStayData = $this->hotelsService->hotelQueryStay($hotelStay);
                $date = (string) $hotelStayData['date'];
            }
            if (! $offer
                || ! $this->siteContextService->validDate($date)
                || $date < date('Y-m-d')
                || $target === false
                || $target <= 0
                || $target > 1000000) {
                throw new \DomainException('راجع العرض والتاريخ والسعر المطلوب.');
            }
            $retryParams = [
                'offer_id' => $oid,
                'date' => $date,
            ];
            if ($hotelStayData !== []) {
                $retryParams = array_merge($retryParams, $hotelStayData);
            }
            $retryUrl = $this->siteContextService->url('/alerts', $retryParams);
            $targetAmount = round((float) $target, 2);
            $stayHash = $hotelStayData !== []
                ? sha1(json_encode($hotelStayData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))
                : '';
            $currentPrice = $this->priceAlertCurrentPrice($offer, $date, $hotelStayData);
            if ($currentPrice === null) {
                $this->siteContextService->flash($this->bookingLifecycleService->serviceText(
                    'لا يوجد سعر متاح حاليًا لهذا العرض في التاريخ المحدد لإنشاء تنبيه.',
                    'This offer has no available price for the selected date, so a price alert cannot be created.'
                ), 'error');
                $this->travelBookingService->redirect($retryUrl);
            }
            if ((float) $target >= $currentPrice) {
                $formattedCurrentPrice = number_format($currentPrice, 2, '.', '');
                $this->siteContextService->flash($this->bookingLifecycleService->serviceText(
                    'السعر الحالي للعرض '.$formattedCurrentPrice.' ريال؛ أدخل حدًا أقل من السعر الحالي ليعمل التنبيه عند انخفاضه.',
                    'The current offer price is SAR '.$formattedCurrentPrice.'; enter a lower threshold to be alerted if the price drops.'
                ), 'error');
                $this->travelBookingService->redirect($retryUrl);
            }
            $duplicate = $this->connection->table('price_alerts')
                ->where('user_id', $u['id'])
                ->where('offer_id', $oid)
                ->where('travel_date', $date)
                ->where('target_price', number_format($targetAmount, 2, '.', ''))
                ->where('stay_hash', $stayHash)
                ->exists();
            if ($duplicate) {
                $this->siteContextService->flash($this->bookingLifecycleService->serviceText(
                    'لديك تنبيه محفوظ لهذا العرض في هذا الموعد وبالسعر نفسه.',
                    'You already have an alert for this offer on these dates at the same price.'
                ), 'error');
                $this->travelBookingService->redirect($retryUrl);
            }
            try {
                $this->connection->table('price_alerts')
                    ->insert([
                        'user_id' => $u['id'],
                        'offer_id' => $oid,
                        'travel_date' => $date,
                        'target_price' => $targetAmount,
                        'stay_data' => $hotelStayData !== []
                            ? json_encode($hotelStayData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                            : null,
                        'stay_hash' => $stayHash,
                    ]);
            } catch (QueryException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                $this->siteContextService->flash($this->bookingLifecycleService->serviceText(
                    'لديك تنبيه محفوظ لهذا العرض في هذا الموعد وبالسعر نفسه.',
                    'You already have an alert for this offer on these dates at the same price.'
                ), 'error');
                $this->travelBookingService->redirect($retryUrl);
            }
            $this->siteContextService->flash('تم حفظ التغييرات.');
            $this->travelBookingService->redirect('/alerts');
        }

        $title = $this->bookingLifecycleService->serviceText('تنبيهات الأسعار', 'Price alerts');
        $alerts = $this->connection->table('price_alerts as a')
            ->leftJoin('offers as o', 'o.id', '=', 'a.offer_id')->where('a.user_id', $u['id'])
            ->orderByDesc('a.id')->get([
                'a.*', 'o.id as matched_offer_id', 'o.active as offer_active', 'o.title', 'o.title_en',
                'o.kind', 'o.city_from', 'o.city_from_en', 'o.city_to', 'o.city_to_en',
                'o.flight_details', 'o.aircraft_label', 'o.price',
            ]);
        foreach ($alerts as $alert) {
            $endedReason = '';
            $alertDate = (string) $alert->travel_date;
            $offerFound = ! empty($alert->matched_offer_id);
            if ($alertDate < date('Y-m-d')) {
                $endedReason = $this->bookingLifecycleService->serviceText('انتهى موعد الرحلة.', 'Travel date has passed.');
            } elseif (! $offerFound || (int) ($alert->offer_active ?? 0) !== 1) {
                $endedReason = $this->bookingLifecycleService->serviceText('العرض لم يعد متاحًا.', 'The offer is no longer available.');
            } elseif (($alert->kind ?? '') === 'flight'
                && ! $this->flightScheduleService->isAvailable([
                    'id' => (int) $alert->offer_id,
                    'flight_details' => (string) ($alert->flight_details ?? ''),
                    'city_from' => (string) ($alert->city_from ?? ''),
                ], $alertDate)) {
                $endedReason = $alertDate === date('Y-m-d')
                    ? $this->bookingLifecycleService->serviceText('انتهى موعد مغادرة الرحلة.', 'Flight departure time has passed.')
                    : $this->bookingLifecycleService->serviceText('لم تعد الرحلة متاحة في هذا التاريخ.', 'The flight is no longer scheduled for this date.');
            }
            if ((int) $alert->active === 1 && $endedReason !== '') {
                $this->connection->table('price_alerts')
                    ->where('id', (int) $alert->id)
                    ->where('user_id', $u['id'])
                    ->update(['active' => 0]);
                $alert->active = 0;
            }
            $alert->is_ended = (int) $alert->active !== 1;
            $alert->ended_reason = $endedReason !== '' ? $endedReason : ($alert->is_ended
                ? $this->bookingLifecycleService->serviceText('تم إيقاف هذا التنبيه.', 'This alert is inactive.')
                : '');
            if (! $offerFound) {
                $alert->title = $this->bookingLifecycleService->serviceText('رحلة لم تعد متاحة', 'Flight no longer available');
                $alert->title_en = 'Flight no longer available';
                $alert->kind = 'flight';
                $alert->city_from = '';
                $alert->city_to = '';
            }
            $flightOfferData = (array) $alert;
            $flightOfferData['id'] = (int) $alert->offer_id;
            $alert->flightInfo = ($alert->kind ?? '') === 'flight' && $offerFound
                ? $this->flightInfoService->flightInfo($flightOfferData, $alertDate)
                : null;
            $alertOffer = $offerFound && (int) ($alert->offer_active ?? 0) === 1
                ? $this->travelBookingService->offer((int) $alert->offer_id)
                : null;
            $alert->hotelStay = json_decode((string) ($alert->stay_data ?? ''), true) ?: [];
            $alert->currentPrice = $alertOffer
                ? $this->priceAlertCurrentPrice($alertOffer, $alertDate, $alert->hotelStay)
                : null;
        }
        $offers = $this->connection->table('offers')
            ->where('active', 1)
            ->orderBy('title')
            ->get(['id', 'kind', 'title', 'title_en', 'city_from', 'city_to']);
        $selectedOfferId = $this->siteContextService->queryId('offers', 'offer_id');
        $alertDate = (string) ($this->request->query('date') ?? '');
        $selectedOffer = $selectedOfferId > 0 ? $this->travelBookingService->offer($selectedOfferId) : null;
        $alertStay = [];
        $alertCurrentPrice = null;
        if ($selectedOffer && ($selectedOffer['kind'] ?? '') === 'hotel') {
            $queryStay = $this->request->query->all();
            $checkIn = $alertDate !== '' ? $alertDate : (new \DateTimeImmutable(date('Y-m-d')))->modify('+1 day')->format('Y-m-d');
            if (! $this->siteContextService->validDate($checkIn) || $checkIn < date('Y-m-d')) {
                $checkIn = (new \DateTimeImmutable(date('Y-m-d')))->modify('+1 day')->format('Y-m-d');
            }
            $checkOut = (string) ($queryStay['end'] ?? '');
            if (! $this->siteContextService->validDate($checkOut) || $checkOut <= $checkIn) {
                $checkOut = (new \DateTimeImmutable($checkIn))->modify('+1 day')->format('Y-m-d');
            }
            $queryStay['date'] = $checkIn;
            $queryStay['end'] = $checkOut;
            $alertStay = $this->hotelsService->hotelQueryStay($this->hotelsService->hotelStay($queryStay));
            $alertDate = $checkIn;
        }
        $suggestedTargetPrice = '';
        if ($selectedOfferId > 0
            && $this->siteContextService->validDate($alertDate)
            && $alertDate >= date('Y-m-d')) {
            $alertCurrentPrice = $selectedOffer ? $this->priceAlertCurrentPrice($selectedOffer, $alertDate, $alertStay) : null;
            if ($alertCurrentPrice !== null && $alertCurrentPrice > 1) {
                $suggestedTargetPrice = number_format(round($alertCurrentPrice - 1, 2), 2, '.', '');
            }
        }

        return $this->portalLayoutService->page($title, $this->views->make('site.account.alerts', [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'alerts' => $alerts,
            'offers' => $offers,
            'selectedOfferId' => $selectedOfferId,
            'selectedOfferKind' => (string) ($selectedOffer['kind'] ?? ''),
            'alertStay' => $alertStay,
            'alertDate' => $alertDate,
            'alertEnd' => (string) ($alertStay['end'] ?? ''),
            'alertCurrentPrice' => $alertCurrentPrice,
            'suggestedTargetPrice' => $suggestedTargetPrice,
            'input' => $this->request,
            'siteContextService' => $this->siteContextService,
            'travelBookingService' => $this->travelBookingService,
            'opening' => $this->accountUiService->accountShellOpen($title, 'alerts'),
        ]));
    }

    private function priceAlertCurrentPrice(array $offer, string $date, array $stayContext = []): ?float
    {
        if (($offer['kind'] ?? '') === 'flight') {
            if ((int) ($this->travelBookingService->remainingSeats($offer, $date) ?? 0) < 1) {
                return null;
            }
            $price = $this->flightPlansService->flightLowestPrice($offer, $date);

            return $price > 0 ? $price : null;
        }

        $stayContext['date'] = $date;
        $stayContext['end'] = (string) ($stayContext['end'] ?? (new \DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d'));
        try {
            $stay = $this->hotelsService->hotelStay($stayContext);
        } catch (\DomainException) {
            return null;
        }
        $roomIds = $this->connection->table('hotel_rooms')
            ->where('offer_id', $offer['id'])
            ->where('active', 1)
            ->pluck('id');
        $prices = [];
        foreach ($roomIds as $roomId) {
            $room = $this->hotelsService->hotelRoom((int) $roomId);
            if (! $room) {
                continue;
            }
            try {
                $quote = $this->hotelsService->hotelQuote($room, $stay);
                if ($quote['available'] && (float) $quote['total'] > 0) {
                    $prices[] = (float) $quote['total'];
                }
            } catch (\DomainException) {
                continue;
            }
        }

        return $prices ? min($prices) : null;
    }

    /** Return the next scheduled flight instance for presenting its local times in the account card. */
    private function favoriteFlightDisplayDate(array $offer, array $schedule): ?string
    {
        $today = date('Y-m-d');
        if (($schedule['type'] ?? '') === 'single') {
            $date = (string) ($schedule['date'] ?? '');

            return $this->siteContextService->validDate($date)
                && $date >= $today
                && $this->flightScheduleService->isAvailable($offer, $date) ? $date : null;
        }
        if (($schedule['type'] ?? '') !== 'recurring') {
            return null;
        }

        $start = (string) ($schedule['start_date'] ?? '');
        $end = (string) ($schedule['end_date'] ?? '');
        if (! $this->siteContextService->validDate($start)
            || ! $this->siteContextService->validDate($end)
            || $end < $today) {
            return null;
        }
        $candidate = max($today, $start);
        $lastDate = min($end, (new \DateTimeImmutable($candidate))->modify('+7 days')->format('Y-m-d'));
        for ($day = new \DateTimeImmutable($candidate); $day->format('Y-m-d') <= $lastDate; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            if ($this->flightScheduleService->isAvailable($offer, $date)) {
                return $date;
            }
        }

        return null;
    }

    public function notifications(): Response
    {
        $u = $this->accountUser();
        if ($this->request->isMethod('post')) {
            $this->portalLayoutService->checkCsrf();
            $this->siteContextService->flash('تم حفظ التغييرات.');
            $this->travelBookingService->redirect('/notifications');
        }

        $title = $this->bookingLifecycleService->serviceText('الإشعارات', 'Notifications');
        $index = $this->siteContextService->currentLanguage() === 'en' ? 1 : 0;
        $notices = $this->connection->table('notification_outbox')->where('user_id', $u['id'])
            ->orderByDesc('id')->limit(100)->get(['subject', 'body', 'created_at'])
            ->map(static function (object $row) use ($index): array {
                $subject = explode(' | ', $row->subject);
                $body = explode(' | ', $row->body);
                return [
                    'subject' => $subject[$index] ?? $subject[0],
                    'body' => $body[$index] ?? $body[0],
                    'created' => new \DateTimeImmutable($row->created_at),
                ];
            });

        return $this->portalLayoutService->page($title, $this->views->make('site.account.notifications', [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'notices' => $notices,
            'opening' => $this->accountUiService->accountShellOpen($title, 'notifications'),
            'message' => $this->siteContextService->takeFlash(),
        ]));
    }

    public function loyalty(): Response
    {
        $u = $this->accountUser();
        if ($this->request->isMethod('post')) {
            $this->portalLayoutService->checkCsrf();
            $this->siteContextService->flash('تم حفظ التغييرات.');
            $this->travelBookingService->redirect('/loyalty');
        }

        $title = $this->bookingLifecycleService->serviceText('نقاط الولاء', 'Loyalty points');
        $ledger = $this->connection->table('loyalty_ledger')->where('user_id', $u['id']);
        $balance = (clone $ledger)->sum('points');
        $entries = $ledger->orderByDesc('id')->limit(100)->get(['created_at', 'details', 'points']);
        $entries = $entries->map(function (object $entry): object {
            $entry->is_positive = (int) $entry->points >= 0;
            $entry->display_details = match ((string) $entry->details) {
                'نقاط الحجز المكتمل' => $this->bookingLifecycleService->serviceText(
                    'نقاط حجز مكتمل', 'Completed booking points'
                ),
                'استبدال نقاط للطلب' => $this->bookingLifecycleService->serviceText(
                    'استخدام نقاط في حجز', 'Points used on a booking'
                ),
                'عكس نقاط الطلب الملغي' => $this->bookingLifecycleService->serviceText(
                    'عكس نقاط حجز ملغي', 'Points reversed for cancelled booking'
                ),
                default => $entry->details,
            };

            return $entry;
        });

        return $this->portalLayoutService->page($title, $this->views->make('site.account.loyalty', [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'balance' => $balance,
            'entries' => $entries,
            'opening' => $this->accountUiService->accountShellOpen($title, 'loyalty'),
            'message' => $this->siteContextService->takeFlash(),
        ]));
    }

    public function deleteTraveler(): Response
    {
        $user = $this->travelBookingService->requireUser();
        $this->response->headers->set('Cache-Control', 'private, no-store');
        $this->portalLayoutService->checkCsrf();
        $this->connection->table('saved_travelers')
            ->where('id', (int) ($this->request->post('id') ?? 0))
            ->where('user_id', $user['id'])
            ->delete();
        $this->siteContextService->flash($this->bookingLifecycleService->serviceText(
            'تم حذف بيانات المسافر.', 'Saved traveler deleted.'
        ));
        $this->travelBookingService->redirect('/travelers');

        return $this->response;
    }

    public function deleteAlert(): Response
    {
        $user = $this->travelBookingService->requireUser();
        $this->response->headers->set('Cache-Control', 'private, no-store');
        $this->portalLayoutService->checkCsrf();
        $this->connection->table('price_alerts')
            ->where('id', (int) ($this->request->post('id') ?? 0))
            ->where('user_id', $user['id'])
            ->delete();
        $this->siteContextService->flash($this->bookingLifecycleService->serviceText(
            'تم حذف تنبيه السعر.', 'Price alert deleted.'
        ));
        $this->travelBookingService->redirect('/alerts');

        return $this->response;
    }

    public function savedTravelerCheckoutHtml(): string
    {
        $u = $this->travelBookingService->user();
        if (! $u) {
            return '';
        }

        $q = $this->connection->table('saved_travelers')
            ->select('id', 'full_name')
            ->where('user_id', $u['id'])
            ->orderByRaw('full_name')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rows = $q->all();
        if (! $rows) {
            return '';
        }

        return $this->views->make(
            'site.account-extras-dispatch.saved-traveler-checkout-html.saved-traveler-list',
            ['rows' => $rows ?? null]
        )->render();
    }

    public function travelerData(): Response
    {
        $u = $this->travelBookingService->requireUser();
        if ($this->request->method() !== 'POST') {
            $this->response->setStatusCode(405);
            throw new HttpResponseException($this->response);
        }
        $this->portalLayoutService->checkCsrf();

        $q = $this->connection->table('saved_travelers')
            ->where('id', (int) ($this->request->post('id') ?? 0))
            ->where('user_id', $u['id'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $r = $q->first(null, false);
        $this->response->headers->set('Cache-Control', 'private, no-store');
        $this->response->headers->set('Content-Type', 'application/json; charset=utf-8');
        if (! $r) {
            $this->response->setStatusCode(404);
            $this->response->setContent(json_encode(['error' => 'Not found']));

            return $this->response;
        }
        $this->response->setContent(json_encode(
            [
                'full_name' => $r['full_name'],
                'nationality' => $r['nationality'],
                'birth_date' => $r['birth_date'],
                'passport_number' => $this->travelBookingService->decryptPassport($r['passport_encrypted']),
                'passport_expiry' => $r['passport_expiry'],
            ],
            JSON_THROW_ON_ERROR
        ));

        return $this->response;
    }
}
