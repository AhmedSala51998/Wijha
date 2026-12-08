<?php

namespace App\Services;

use App\Repositories\BookingRepository;
use App\Repositories\OfferRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class TravelBookingService
{
    /** @var array<string, float> */
    private array $demoFlightPriceCache = [];

    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly OfferRepository $offers,
        private readonly BookingRepository $bookings,
        private readonly AuthFactory $auth,
        private readonly AuthSecurityService $authSecurityService,
        private readonly SiteContextService $siteContextService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly TravelAccountService $travelAccountService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function booking(int $id): ?array
    {
        return $this->bookings->findWithOffer($id);
    }

    public function decryptPassport(string $encoded): ?string
    {
        if (! $this->passportKeyReady()) {
            return null;
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(
            substr($raw, 28),
            'aes-256-gcm',
            $this->keyBytes(),
            OPENSSL_RAW_DATA,
            substr($raw, 0, 12),
            substr($raw, 12, 16)
        );

        return $plain === false ? null : $plain;
    }

    public function demoFlightPrice(array $offer, string $date): float
    {
        $base = (float) $offer['price'];
        if (($offer['kind'] ?? '') !== 'flight'
            || ! $this->siteContextService->validDate($date)) {
            return round($base, 2);
        }
        $cacheKey = (int) $offer['id'].'|'.$date.'|'.$base;
        if (array_key_exists($cacheKey, $this->demoFlightPriceCache)) {
            return $this->demoFlightPriceCache[$cacheKey];
        }
        $settings = $this->siteSettingsService->flightDateSettings((int) $offer['id'], $date);
        if (isset($settings['price'])) {
            return $this->demoFlightPriceCache[$cacheKey] = max(0.01, round((float) $settings['price'], 2));
        }

        return $this->demoFlightPriceCache[$cacheKey] = max(0.01, round($base, 2));
    }

    public function encryptPassport(string $value): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            $value,
            'aes-256-gcm',
            $this->keyBytes(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed');
        }

        return base64_encode($iv.$tag.$cipher);
    }

    public function keyBytes(): string
    {
        $hex = $this->siteContextService->cfg('APP_KEY');
        if (! preg_match('/^[a-fA-F0-9]{64}$/', $hex)) {
            throw new \RuntimeException('APP_KEY must be 64 hex characters');
        }

        return hex2bin($hex);
    }

    public function languageLink(string $lang): string
    {
        $path = parse_url($this->request->getRequestUri() ?? '/', PHP_URL_PATH) ?: '/';
        $base = $this->siteContextService->basePath();
        if ($base !== '' && str_starts_with($path, $base.'/')) {
            $path = substr($path, strlen($base));
        }
        parse_str(
            parse_url($this->request->getRequestUri() ?? '/', PHP_URL_QUERY) ?: '',
            $query
        );
        $query['lang'] = $lang;

        return $path.'?'.http_build_query($query);
    }

    public function loginThrottle(
        string $scope,
        string $identity,
        bool $failed = false,
        bool $clear = false,
    ): bool {
        return $this->authSecurityService->authRateAllowed($scope, $identity, $failed, $clear);
    }

    public function money(mixed $n): string
    {
        return $this->travelAccountService->currencyMoney($n);
    }

    public function nights(array $offer, string $start, string $end): int
    {
        if ($offer['kind'] !== 'hotel') {
            return 1;
        }
        $days = (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days;

        return max(1, $days);
    }

    public function normalizePassport(string $value): string
    {
        $value = mb_strtoupper(trim($value), 'UTF-8');
        $value = strtr(
            $value,
            [
                '٠' => '0',
                '١' => '1',
                '٢' => '2',
                '٣' => '3',
                '٤' => '4',
                '٥' => '5',
                '٦' => '6',
                '٧' => '7',
                '٨' => '8',
                '٩' => '9',
                '۰' => '0',
                '۱' => '1',
                '۲' => '2',
                '۳' => '3',
                '۴' => '4',
                '۵' => '5',
                '۶' => '6',
                '۷' => '7',
                '۸' => '8',
                '۹' => '9',
            ]
        );

        return preg_replace('/[\s\x{00A0}\-]+/u', '', $value) ?? '';
    }

    public function offer(int $id): ?array
    {
        return $this->offers->findActive($id);
    }

    public function offerByPublicSlug(string $slug): ?array
    {
        if (! preg_match('/^[a-f0-9]{40}$/D', $slug)) {
            return null;
        }
        $id = (int) ($this->connection->table('offers')->where('public_slug', $slug)->value('id') ?? 0);

        return $id > 0 ? $this->offer($id) : null;
    }

    public function offerFromUrl(string $slug, int $legacyId = 0): ?array
    {
        return $slug !== '' ? $this->offerByPublicSlug($slug) : ($legacyId > 0 ? $this->offer($legacyId) : null);
    }

    public function publicOfferSlug(int $id): string
    {
        $slug = $this->connection->table('offers')->where('id', $id)->value('public_slug');
        if (is_string($slug) && preg_match('/^[a-f0-9]{40}$/D', $slug)) {
            return $slug;
        }
        $slug = bin2hex(random_bytes(20));
        $this->connection->table('offers')->where('id', $id)->whereNull('public_slug')
            ->update(['public_slug' => $slug]);

        return (string) ($this->connection->table('offers')->where('id', $id)->value('public_slug') ?? $slug);
    }

    public function ownedBooking(int $id): ?array
    {
        $u = $this->user();
        if (! $u) {
            return null;
        }

        return $this->bookings->findForCustomer($id, (int) $u['id']);
    }

    public function ownedBookingByReference(string $reference): ?array
    {
        $u = $this->user();
        if (! $u || ! preg_match('/^WJ-[A-F0-9]{10}$/D', $reference)) {
            return null;
        }

        return $this->bookings->findForCustomerReference($reference, (int) $u['id']);
    }

    public function pagination(
        string $route,
        int $current,
        int $pages,
        array $filters = [],
    ): string {
        if ($pages < 2) {
            return '';
        }
        $en = $this->siteContextService->currentLanguage() === 'en';
        $viewData = [];
        $viewData['pagination'] = ['en' => $en ?? null];
        foreach (range(max(1, $current - 2), min($pages, $current + 2)) as $number) {
            $query = array_merge($filters, ['p' => $number]);
            $viewData['number-rows1'][] = [
                'siteContextService' => $this->siteContextService,
                'path' => '/'.str_replace('_', '-', trim($route, '/')) ?? null,
                'query' => $query ?? null,
                'number' => $number ?? null,
                'current' => $current ?? null,
            ];
        }

        return $this->views->make('shared.travel-booking.pagination.content-2', ['sections' => $viewData ?? []])->render();
    }

    public function passportFormatError(string $number, string $issuer): ?string
    {
        $value = $this->normalizePassport($number);
        if (! preg_match('/^[A-Z0-9]{5,20}$/', $value)) {
            return 'اكتب من ٥ إلى ٢٠ حرفًا إنجليزيًا أو رقمًا كما على صفحة '
                .'الجواز، دون رموز.';
        }
        if ($issuer === 'USA' && ! preg_match('/^[A-Z][0-9]{8}$/', $value)) {
            return ('الجواز الأمريكي من التصميم الحديث: حرف إنجليزي يتبعه ٨ أرقام. '
                .'إذا كان جوازك ')
                .'بتصميم أقدم، اختر جهة إصدار أخرى للمراجعة اليدوية.';
        }
        if ($issuer === 'CHN'
            && ! preg_match('/^(?:[GE][0-9]{8}|E[A-HJ-NP-Z][0-9]{7})$/', $value)) {
            return 'الجواز الصيني العادي: رقم من ٩ خانات يبدأ بحرف إصدار ويتبعه '
                .'أرقام حسب السلسلة.';
        }

        return null;
    }

    public function passportKeyReady(): bool
    {
        return (bool) preg_match('/^[a-fA-F0-9]{64}$/', $this->siteContextService->cfg('APP_KEY'));
    }

    public function redirect(string $path): never
    {
        $path = $this->siteContextService->canonicalUrl($path);
        $base = $this->siteContextService->basePath();
        $target = $base !== '' && str_starts_with($path, $base.'/') ? $path : $base.$path;
        $redirect = new RedirectResponse($target, 303, $this->response->headers->all());
        $redirect->setContent('');

        throw new HttpResponseException($redirect);
    }

    public function remainingSeats(array $offer, ?string $date = null): ?int
    {
        if (($offer['kind'] ?? '') !== 'flight' || ! $date
            || ! $this->siteContextService->validDate($date)) {
            return null;
        }
        $settings = $this->siteSettingsService->flightDateSettings((int) $offer['id'], $date);
        if (! empty($settings['closed'])) {
            return 0;
        }
        $capacity = (int) ($settings['capacity'] ?? $offer['seat_capacity'] ?? 0);
        if ($capacity < 1) {
            return 0;
        }
        if ((($this->request->attributes->get('flight_search_seats')[$date] ?? null) !== null)
            && array_key_exists(
                (int) $offer['id'],
                $this->request->attributes->get('flight_search_seats')[$date]
            )) {
            return max(
                0,
                $capacity - $this->request->attributes->get('flight_search_seats')[$date][(int) $offer['id']]
            );
        }

        $q = $this->connection->table('booking_flight_legs as l')
            ->join('bookings as b', 'b.id', '=', 'l.booking_id')
            ->selectRaw('COALESCE(SUM(l.seat_count),0)')
            ->whereRaw('l.offer_id=? AND l.travel_date=? AND (b.status IN (\'paid\',\'paid_demo\',\'company_credit\') OR '
            .'(b.status=\'pending_payment\' AND (b.hold_expires_at IS NULL OR '
            .'b.hold_expires_at>NOW())))', [(int) $offer['id'], $date])
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return max(0, $capacity - (int) (array_values($q->first(null, []))[0] ?? false));
    }

    public function requireUser(): array
    {
        $u = $this->user();
        if (! $u) {
            $this->session->put('portal.after_login', $this->request->getRequestUri() ?? '/');
            $this->redirect('/login');
        }

        return $u;
    }

    public function seatBadge(array $offer, ?string $date = null): string
    {
        if (($offer['kind'] ?? '') !== 'flight') {
            return '';
        }
        $capacity = (int) ($offer['seat_capacity'] ?? 0);
        if ($capacity < 1) {
            return '';
        }
        $left = $this->remainingSeats($offer, $date);
        $en = $this->siteContextService->currentLanguage() === 'en';
        $tone = $left === null ? 'unselected' : ($left === 0 ? 'sold' : ($left <= max(10, (int) ceil($capacity *
            0.15)) ? 'low' : ''));
        $heading = $left === null ? $en ? 'Check seat availability' : 'اعرض المقاعد المتاحة' : ($left === 0 ?
            $en ? 'No seats available' : 'لا توجد مقاعد متاحة' : ($en ? $this->siteContextService->h($left).
            ' seats left' : 'متبقي '.$this->siteContextService->h($left).' مقعد'));
        $detail = $left === null ? $en ? 'Select a travel date to see remaining seats' :
            'حدّد تاريخ السفر لمعرفة العدد المتبقي' : ($en ? 'Out of '.$this->siteContextService->h($capacity)
            .' seats · '
            .$this->siteContextService->h($date) : 'من أصل '.$this->siteContextService->h($capacity)
            .' مقعد · '
            .$this->siteContextService->h($date));
        $aircraft = trim((string) ($offer['aircraft_label'] ?: 'طائرة تجريبية'));
        $aircraftLabels = $en ? [
            'طائرة متوسطة (تجريبية)' => 'Medium aircraft (demo)',
            'طائرة صغيرة (تجريبية)' => 'Small aircraft (demo)',
            'طائرة كبيرة (تجريبية)' => 'Large aircraft (demo)',
            'رحلة تجريبية' => 'Demo flight',
            'طائرة تجريبية' => 'Demo aircraft',
        ] : [
            'Medium aircraft (demo)' => 'طائرة متوسطة (تجريبية)',
            'Small aircraft (demo)' => 'طائرة صغيرة (تجريبية)',
            'Large aircraft (demo)' => 'طائرة كبيرة (تجريبية)',
            'Demo flight' => 'رحلة تجريبية',
            'Demo aircraft' => 'طائرة تجريبية',
        ];
        $aircraft = $aircraftLabels[$aircraft] ?? $aircraft;

        return $this->views->make(
            'shared.travel-booking.seat-badge.seat-availability',
            [
                'tone' => $tone ?? null,
                'heading' => $heading ?? null,
                'aircraft' => $aircraft ?? null,
                'detail' => $detail ?? null,
                'left' => $left,
                'capacity' => $capacity,
            ]
        )->render();
    }

    public function socialIcon(string $name): string
    {
        return $this->views->make(
            'shared.travel-booking.social-icon.svg',
            ['name' => $name],
        )->render();
    }

    public function user(): ?array
    {
        if (empty($this->session->get('portal.user_id'))) {
            return null;
        }
        $guard = $this->auth->guard('customer');
        $customer = $guard->user();
        if (! $customer) {
            return null;
        }
        $u = $customer->only(['id', 'name', 'email', 'password_hash']);
        $fingerprint = hash('sha256', $u['password_hash']);
        if ((($this->session->get('portal.auth_fingerprint') ?? null) !== null)
            && ! hash_equals($this->session->get('portal.auth_fingerprint'), $fingerprint)) {
            $guard->logout();
            $this->session->forget('portal.user_id');
            $this->session->forget('portal.auth_fingerprint');
            $this->siteContextService->flash(
                $this->bookingLifecycleService->text('travel.your_password_changed_sign_in_again')
            );

            return null;
        }
        $this->session->put('portal.auth_fingerprint', $fingerprint);
        unset($u['password_hash']);

        return $u;
    }
}
