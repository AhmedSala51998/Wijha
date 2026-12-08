<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class TravelAccountService
{
    public function __construct(
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Factory $views,
    ) {}

    public function accountLinks(): string
    {
        $viewData = [];
        $viewData['profile-actions'] = true;
        foreach ([
            'profile_settings' => ['إعدادات الحساب', 'Account settings'],
            'travelers' => ['المسافرون المحفوظون', 'Saved travelers'],
            'favorites' => ['المفضلة', 'Favorites'],
            'alerts' => ['تنبيهات الأسعار', 'Price alerts'],
            'notifications' => ['الإشعارات', 'Notifications'],
            'loyalty' => ['نقاط الولاء', 'Loyalty points'],
        ] as $key => $label) {
            $viewData['label-rows1'][] = [
                'key' => $key ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
            ];
        }

        return $this->views->make('site.travel-account.account-links.content', ['bodySections' => $viewData ??
            []])->render();
    }

    public function currencyMoney(mixed $value): string
    {
        $code = empty($this->session->get('portal.admin')) ? $this->session->get('portal.currency') ?? 'SAR' : 'SAR';
        static $rates = null;
        if ($rates === null) {
            $rates = [];
            try {
                foreach ($this->connection->table('currency_rates')
                    ->where('active', 1)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row) as $r) {
                    $rates[$r['code']] = (float) $r['rate'];
                }
            } catch (\Throwable $exception) {
                if ($exception instanceof HttpResponseException) {
                    throw $exception;
                }
                $rates = ['SAR' => 1];
            }
        }
        if (! isset($rates[$code])) {
            $code = 'SAR';
        }

        return number_format((float) $value * $rates[$code], 2).' '
            .($code === 'SAR' ? 'ر.س' : $code);
    }

    /** Compact controls for flight results; saved IDs are fetched once per request. */
    public function flightCardUtilities(int $id, string $date): string
    {
        static $savedByUser = [];
        static $alertsByUserAndDate = [];
        $uid = (int) ($this->session->get('portal.user_id') ?? 0);
        if ($uid && ! isset($savedByUser[$uid])) {

            $q = $this->connection->table('user_favorites')
                ->select('offer_id')
                ->where('user_id', $uid)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $savedByUser[$uid] = array_fill_keys(array_map('intval', $q->map(static fn (array $row) => array_values($row)[0])->all()), true);
        }
        $saved = isset($savedByUser[$uid][$id]);
        $alertCacheKey = $uid.'|'.$date;
        if ($uid && ! isset($alertsByUserAndDate[$alertCacheKey])) {
            $alertsByUserAndDate[$alertCacheKey] = [];
            foreach ($this->connection->table('price_alerts')
                ->selectRaw('offer_id, COUNT(*) AS alert_count')
                ->where('user_id', $uid)
                ->where('travel_date', $date)
                ->where('active', 1)
                ->groupBy('offer_id')
                ->get() as $row) {
                $alertsByUserAndDate[$alertCacheKey][(int) $row->offer_id] = (int) $row->alert_count;
            }
        }
        $alertCount = $uid ? (int) ($alertsByUserAndDate[$alertCacheKey][$id] ?? 0) : 0;
        $favoriteLabel = $this->bookingLifecycleService->serviceText(
            $saved ? 'إزالة من المفضلة' : 'حفظ في المفضلة',
            $saved ? 'Remove from favorites' : 'Save to favorites'
        );
        $alertLabel = $this->bookingLifecycleService->text('travel.price_alert');

        return $this->views->make(
            'site.travel-account.flight-card-utilities.flight-card-utilities',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'id' => $id ?? null,
                'saved' => $saved ?? null,
                'favoriteLabel' => $favoriteLabel ?? null,
                'siteContextService' => $this->siteContextService,
                'date' => $date ?? null,
                'alertLabel' => $alertLabel ?? null,
                'alertCount' => $alertCount,
            ]
        )->render();
    }

    public function offerActions(int $id, ?string $date = null, array $stay = []): string
    {
        $params = ['offer_id' => $id];
        if ($stay !== []) {
            $params = array_merge($params, $stay);
        } elseif ($date) {
            $params['date'] = $date;
        }

        return $this->views->make(
            'site.travel-account.offer-actions.profile-actions',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'id' => $id ?? null,
                'alertUrl' => $this->siteContextService->url('/alerts', $params),
            ]
        )->render();
    }
}
