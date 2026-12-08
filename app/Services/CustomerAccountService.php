<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class CustomerAccountService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AccountUiService $accountUiService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function showAccount(): Response
    {
        $u = $this->travelBookingService->requireUser();

        $q = $this->connection->table('bookings')
            ->selectRaw('COUNT(*) total,COALESCE(SUM(status IN (\'paid\',\'paid_demo\')),0) '
            .'completed,COALESCE(SUM(status=\'pending_payment\'),0) pending')
            ->where('user_id', $u['id'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $stats = $q->first(null, false);

        $q = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->selectRaw('b.*,o.title,o.kind,o.flight_details AS offer_flight_details')
            ->where('b.user_id', $u['id'])
            ->orderByRaw('b.created_at DESC,b.id DESC')
            ->limit(3)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $recent = $q->all();
        $viewData = [];
        $viewData['account-welcome'] = [
            'accountUiService' => $this->accountUiService,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'u' => $u ?? null,
        ];
        foreach ([
            'total' => ['إجمالي الحجوزات', 'Total bookings'],
            'completed' => ['الحجوزات المكتملة', 'Completed bookings'],
            'pending' => ['بانتظار الدفع', 'Awaiting payment'],
        ] as $key => $label) {
            $viewData['label-rows1'][] = [
                'stats' => $stats ?? null,
                'key' => $key ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
            ];
        }
        $viewData['box-2'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'u' => $u ?? null,
            'input' => $this->request,
        ];
        foreach ($recent as $b) {
            $viewData['b-rows2'][] = ['value' => $this->accountUiService->accountBookingCard($b)];
        }
        if (! $recent) {
            $viewData['box-3'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        }

        return $this->portalLayoutService->page(
            $this->bookingLifecycleService->text('travel.my_account'),
            $this->views->make(
                'site.customer-account.account-overview.content',
                ['sections' => $viewData],
            )
        );
    }

    public function showMy(): Response
    {
        $u = $this->travelBookingService->requireUser();
        $bookingSearch = trim((string) ($this->request->query('q') ?? ''));
        $bookingStatus = (string) ($this->request->query('status') ?? '');
        $kind = (string) ($this->request->query('type') ?? '');
        $where = 'b.user_id=?';
        $params = [$u['id']];
        if (in_array($bookingStatus, ['pending_payment', 'paid', 'paid_demo', 'company_credit', 'cancelled'], true)) {
            $where .= ' AND b.status=?';
            $params[] = $bookingStatus;
        }
        if (in_array($kind, ['flight', 'hotel'], true)) {
            $where .= ' AND o.kind=?';
            $params[] = $kind;
        }
        if ($bookingSearch !== '') {
            $where .= ' AND (b.reference_code LIKE ? OR o.title LIKE ?)';
            $params[] = '%'.$bookingSearch.'%';
            $params[] = '%'.$bookingSearch.'%';
        }
        $bookings = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->whereRaw($where, $params);
        $count = $bookings->count();
        $pages = max(1, (int) ceil($count / 12));
        $current = max(1, min($pages, (int) ($this->request->query('p') ?? 1)));
        $rows = $bookings->select('b.*', 'o.title', 'o.kind', 'o.flight_details as offer_flight_details')
            ->orderByDesc('b.created_at')
            ->orderByDesc('b.id')
            ->forPage($current, 12)
            ->get()->map(static fn (object $row): array => (array) $row)->all();
        $pageData = [];
        $pageData['muted'] = [
            'accountUiService' => $this->accountUiService,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'bookingSearch' => $bookingSearch ?? null,
        ];
        foreach ([
            'pending_payment' => ['بانتظار الدفع', 'Awaiting payment'],
            'paid_demo' => ['مكتمل تجريبيًا', 'Demo completed'],
            'paid' => ['مدفوع', 'Paid'],
            'company_credit' => ['على حساب العميل', 'Company credit'],
            'cancelled' => ['ملغي', 'Cancelled'],
        ] as $v => $label) {
            $pageData['label-rows1'][] = [
                'v' => $v ?? null,
                'bookingStatus' => $bookingStatus ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'label' => $label ?? null,
            ];
        }
        $pageData['btn'] = [
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'kind' => $kind ?? null,
            'count' => $count ?? null,
        ];
        foreach ($rows as $b) {
            $pageData['b-rows2'][] = ['value' => $this->accountUiService->accountBookingCard($b)];
        }
        $pageData['box'] = [
            'rows' => $rows ?? null,
            'bookingLifecycleService' => $this->bookingLifecycleService,
            'travelBookingService' => $this->travelBookingService,
            'current' => $current ?? null,
            'pages' => $pages ?? null,
            'bookingSearch' => $bookingSearch ?? null,
            'bookingStatus' => $bookingStatus ?? null,
            'kind' => $kind ?? null,
            'accountUiService' => $this->accountUiService,
        ];

        return $this->portalLayoutService->page(
            $this->bookingLifecycleService->text('travel.my_bookings_dc3a4b'),
            $this->views->make(
                'site.customer-account.show-my.page-markup',
                ['sections' => $pageData ?? []],
            )
        );
    }
}
