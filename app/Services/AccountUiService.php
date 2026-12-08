<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;

#[Scoped]
final class AccountUiService
{
    public function __construct(
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightPlansService $flightPlansService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Factory $views,
    ) {}

    public function accountBookingCard(array $b): string
    {
        $kind = ($b['kind'] ?? 'flight') === 'hotel';
        $status = $b['status'];
        $label = $status === 'company_credit' ? $this->bookingLifecycleService->serviceText('على حساب العميل', 'Company credit') :
            ($status === 'paid' ? $this->bookingLifecycleService->serviceText('مدفوع', 'Paid') :
            ($status === 'paid_demo' ? $this->bookingLifecycleService->text('travel.demo_completed') :
            ($status === 'cancelled' ? $this->bookingLifecycleService->text('travel.cancelled') : $this
                ->bookingLifecycleService->text('travel.awaiting_payment'))));
        $out = $this->views->make(
            'site.account-ui.account-booking-card.account-booking-card',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'kind' => $kind ?? null,
                'status' => $status ?? null,
                'label' => $label ?? null,
                'b' => $b ?? null,
                'travelBookingService' => $this->travelBookingService,
                'flightPlansService' => $this->flightPlansService,
                'hotelsService' => $this->hotelsService,
                'siteContextService' => $this->siteContextService,
            ]
        )->render();

        return $out;
    }

    public function accountShellClose(): string
    {
        return $this->views->make('site.account-ui.account-shell-close.script')->render();
    }

    public function accountShellOpen(string $title, string $active): string
    {
        $u = $this->travelBookingService->requireUser();
        $menu = [
            'account' => ['نظرة عامة', 'Overview'],
            'my' => ['حجوزاتي', 'My bookings'],
            'profile_settings' => ['بياناتي الشخصية', 'Personal details'],
            'travelers' => ['المسافرون', 'Travelers'],
            'favorites' => ['المفضلة', 'Favorites'],
            'alerts' => ['تنبيهات الأسعار', 'Price alerts'],
            'notifications' => ['الإشعارات', 'Notifications'],
            'loyalty' => ['نقاط الولاء', 'Loyalty points'],
            'support' => ['الدعم والاستفسارات', 'Support'],
        ];
        $viewData = [];
        $viewData['shell'] = [
            'u' => $u ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
        ];
        foreach ($menu as $page => $label) {
            $viewData['label-rows1'][] = [
                'siteContextService' => $this->siteContextService,
                'page' => $page ?? null,
                'active' => $active ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
            ];
        }
        $viewData['account-signout'] = [
            'siteContextService' => $this->siteContextService,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'title' => $title ?? null,
        ];

        return $this->views->make(
            'site.account-ui.account-shell-open.out',
            ['sections' => $viewData ?? []],
        )->render();
    }
}
