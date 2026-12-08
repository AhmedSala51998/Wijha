<?php

namespace App\Services;

use App\Models\AdminStaff;
use Spatie\Permission\Models\Role;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class AdminChangeStatusService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly AdminPermissionCatalogService $roleCatalog,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightPlansService $flightPlansService,
        private readonly GlobalAirlinesService $globalAirlinesService,
        private readonly HotelsReadyService $hotelsReadyService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminChangeStatus(int $id, string $status): void
    {
        if (! in_array($status, ['pending_payment', 'paid', 'paid_demo', 'company_credit', 'cancelled'], true)) {
            throw new \DomainException('حالة غير صحيحة.');
        }
        $connection = $this->connection;
        $connection->unprepared('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $connection->beginTransaction();
        try {

            $q = $connection->table('bookings')
                ->where('id', $id)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $b = $q->first(null, false);
            if ($b && $b['status'] === 'cancelled' && $status !== 'cancelled'
                && in_array(
                    $b['cancel_reason'] ?? '',
                    ['hold_expired', 'service_request', 'customer_unpaid'],
                    true
                )) {
                throw new \DomainException(
                    ('لا يمكن إعادة تفعيل هذا الطلب بعد انتهاء مهلته أو إلغائه '
                        .'وتسوية خدماته. ')
                        .'أنشئ حجزًا جديدًا.'
                );
            }
            if (! $b) {
                throw new \DomainException('الطلب غير موجود.');
            }
            if ($status === 'company_credit' && in_array($b['status'], ['paid', 'paid_demo'], true)) {
                throw new \DomainException('الحجز مسجل كمدفوع من العميل بالفعل، ولا يمكن تحويله إلى حساب العميل.');
            }
            if ($status === 'company_credit' && ! in_array($b['status'], ['pending_payment', 'company_credit'], true)) {
                throw new \DomainException('لا يمكن تحويل طلب ملغي إلى حجز على حساب العميل.');
            }
            if ($b['status'] === 'company_credit' && $status !== 'company_credit') {
                throw new \DomainException('عالج رصيد فاتورة العميل أولًا؛ لا تغيّر حالة الحجز يدويًا.');
            }

            $q = $connection->table('booking_flight_legs')
                ->where('booking_id', $id)
                ->orderByRaw('offer_id,travel_date')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $legs = $q->all();
            // Lock the same offer rows as checkout, in a stable order.
            $ids = array_unique(array_column($legs, 'offer_id'));
            sort($ids, SORT_NUMERIC);
            $offers = [];
            foreach ($ids as $oid) {

                $q = $connection->table('offers')
                    ->where('id', $oid)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $offers[$oid] = $q->first(null, false);
            }
            if ($b['status'] === 'cancelled' && $status !== 'cancelled') {
                $needed = [];
                foreach ($legs as $leg) {
                    $key = $leg['offer_id'].'|'.$leg['travel_date'];
                    $needed[$key] = ($needed[$key] ?? 0) + (int) $leg['seat_count'];
                }
                foreach ($needed as $key => $seats) {
                    [$oid, $date] = explode('|', $key);
                    $o = $offers[$oid];
                    if (! $o['active'] || $date < date('Y-m-d')
                        || $this->travelBookingService->remainingSeats($o, $date) < $seats) {
                        throw new \DomainException('لا يمكن إعادة تفعيل الطلب: رحلة غير متاحة أو المقاعد لا تكفي.');
                    }
                }
            }
            if ($b['status'] === 'cancelled' && $status !== 'cancelled'
                && $this->hotelsReadyService->hotelsReady()) {

                $q = $connection->table('hotel_reservations as r')
                    ->selectRaw('r.*')
                    ->where('r.booking_id', $id)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $reservation = $q->first(null, false);
                if ($reservation) {

                    $q = $connection->table('hotel_rooms')
                        ->where('id', $reservation['room_id'])
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $room = $q->first(null, false);
                    $snap = json_decode($b['flight_details'] ?? '', true);
                    if (isset($snap['hotel_rooms'])) {
                        foreach ($snap['hotel_rooms'] as $part) {

                            $rq = $connection->table('hotel_rooms')
                                ->select('id')
                                ->where('id', $part['room_id'])
                                ->lockForUpdate()
                                ->get()
                                ->map(static fn (object $row): array => (array) $row);
                            $currentRoom = $this->hotelsService->hotelRoom((int) $part['room_id']);
                            if (! $currentRoom || ! $currentRoom['active']
                                || ! $this->hotelsService->hotelQuote($currentRoom, $part['stay'])['available']) {
                                throw new \DomainException('أحد أنواع الغرف غير متاح لإعادة التفعيل.');
                            }
                        }
                    }
                    $stay = $snap['hotel']['stay'] ?? null;
                    $currentOffer = $this->travelBookingService->offer((int) $b['offer_id']);
                    if (! $room || ! $room['active'] || ! $currentOffer || ! $stay
                        || $stay['date'] < date('Y-m-d')
                        || ! $this->hotelsService->hotelQuote($room, $stay)['available']) {
                        throw new \DomainException('لا يمكن إعادة تفعيل حجز الفندق: الغرف غير متاحة.');
                    }
                }
            }
            $connection->table('bookings')
                ->where('id', $id)
                ->update([
                    'status' => $status,
                ]);
            // A cancellation preserves payment history; it does not claim a refund.
            if ($status !== 'cancelled' && $status !== 'company_credit') {
                $paid = in_array($status, ['paid', 'paid_demo'], true);
                $connection->table('payments')
                    ->upsert([
                        'booking_id' => $id,
                        'amount' => $b['total'],
                        'status' => $status === 'paid' ? 'paid' : ($paid ? 'paid_demo' : 'pending'),
                        'paid_at' => $paid ? date('Y-m-d H:i:s') : null,
                    ], ['booking_id'], [
                        'status',
                        'paid_at',
                    ]);
            }
            if (in_array($status, ['paid', 'paid_demo'], true)) {
                $this->bookingLifecycleService->bookingPaidExtras($id);
            }
            if ($status === 'cancelled') {
                $this->bookingLifecycleService->bookingCancelledExtras($b);
            }
            $this->adminToolsService->adminAudit('booking', (string) $id, $b['status'].' → '.$status);
            $connection->commit();
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $connection->rollBack();
            throw $e;
        }
    }

    public function dashboard(): array
    {
        $query = $this->bookingOverviewQuery();
        $stats = $this->bookingTotals($query);
        $cards = $this->summaryCards($stats);
        $panels = [];
        $panels[] = $this->views->make('admin.change-status.admin-render.panel-2', ['sections' => $cards]);
        $totalBookings = (int) ($stats['total'] ?? 0);
        $flightShare = $totalBookings ? (int) round(100 * (int) $stats['flights'] / $totalBookings) : 0;
        $hotelShare = $totalBookings ? (int) round(100 * (int) $stats['hotels'] / $totalBookings) : 0;
        $paidShare = $totalBookings ? (int) round(100 * (int) $stats['paid_count'] / $totalBookings) :
            0;
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.admin-dashboard-sections',
            [
                'adminToolsService' => $this->adminToolsService,
                'stats' => $stats ?? null,
                'flightShare' => $flightShare ?? null,
                'hotelShare' => $hotelShare ?? null,
                'paidShare' => $paidShare ?? null,
            ]
        );
        $latest = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->select('b.id', 'b.reference_code', 'b.contact_name', 'b.contact_email', 'b.total',
                'b.status', 'b.created_at', 'o.title', 'o.kind')
            ->orderByRaw('b.id DESC')
            ->limit(5)
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
        $responseData = [];
        $responseData['box-3'] = true;
        foreach ($latest as $booking) {
            $status = $this->adminToolsService->adminStatus((string) $booking['status']);
            $statusClass = (string) $booking['status'];
            $responseData['booking-rows1'][] = [
                'booking' => $booking ?? null,
                'adminToolsService' => $this->adminToolsService,
                'statusClass' => $statusClass ?? null,
                'status' => $status ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['admin-dashboard-empty'] = ['latest' => $latest ?? null];
        foreach ([
            'bookings' => ['الحجوزات', 'bookings'],
            'offers' => ['العروض', 'offers'],
            'accounting' => ['المحاسبة', 'accounting'],
            'reports' => ['التقارير', 'reports'],
            'statistics' => ['الإحصائيات', 'statistics'],
        ] as $target => [$label, $icon]) {
            $itemViewIndex2 = ($itemViewIndex2 ?? -1) + 1;
            $responseData['item-rows2'][$itemViewIndex2]['btn'] = [
                'adminToolsService' => $this->adminToolsService,
                'target' => $target ?? null,
                'icon' => $icon ?? null,
                'label' => $label ?? null,
            ];
        }
        $responseData['content-2'] = true;
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.panel-4',
            ['sections' => $responseData ?? []],
        );
        $panels[] = $this->views->make('admin.change-status.admin-render.muted');
        $panels[] = $this->popularRoutes($query, 'dashboard');

        return $panels;
    }

    public function reports(): array
    {
        $query = $this->adminToolsService->adminBookingQuery();
        $stats = $this->bookingTotals($query);
        $cards = $this->summaryCards($stats);
        $panels = [];
        $panels[] = $this->views->make('admin.change-status.admin-render.panel', [
            'sections' => ['admin-filters' => ['value' => $this->adminToolsService->adminFilters('reports')]],
        ]);
        $panels[] = $this->views->make('admin.change-status.admin-render.panel-2', ['sections' => $cards]);
        $panels[] = $this->views->make('admin.change-status.admin-render.muted');
        array_push($panels, ...$this->adminToolsService->adminRenderStatistics());
        $panels[] = $this->popularRoutes($query, 'reports');

        return $panels;
    }

    public function statistics(): array
    {
        $query = $this->bookingOverviewQuery();
        $stats = $this->bookingTotals($query);
        $cards = $this->summaryCards($stats);
        $cards += $this->serviceCards($stats);
        $panels = [];
        $panels[] = $this->views->make('admin.change-status.admin-render.panel-2', ['sections' => $cards]);
        $panels[] = $this->views->make('admin.change-status.admin-render.muted');
        array_push($panels, ...$this->adminToolsService->adminRenderStatistics());
        $panels[] = $this->popularRoutes($query, 'statistics');

        return $panels;
    }

    private function bookingOverviewQuery(): Builder
    {
        return $this->connection->table('bookings as b')->join('offers as o', 'o.id', '=', 'b.offer_id');
    }

    private function bookingTotals(Builder $bookingQuery): array
    {
        $q = (clone $bookingQuery)->selectRaw(('COUNT(*) total,'
            .'COALESCE(SUM(b.status=\'pending_payment\'),0) pending,')
                            .('COALESCE(SUM(b.status=\'cancelled\'),0) cancelled,'
                                .'COALESCE(SUM(CASE WHEN ')
                            .'b.status=\'paid\' THEN b.total ELSE 0 END),0) paid,'
                            .('COALESCE(SUM(o.kind=\'flight\'),0) flights,'
                                .'COALESCE(SUM(o.kind=\'hotel\'),0) ')
                            .('hotels,COALESCE(AVG(CASE WHEN b.status=\'paid\' THEN '
                                .'b.total END),0) ')
                            .'average_paid,COALESCE(SUM(b.status=\'paid\'),0) paid_count,'
                            .'COALESCE(ROUND(100*SUM(b.status=\'paid\')/NULLIF(COUNT(*),0),1),0) '
                            .'paid_rate')
            ->get()->map(static fn (object $row): array => (array) $row);
        return $q->first();
    }

    private function summaryCards(array $stats): array
    {
        $responseData = [];
        $responseData['admin-stats'] = true;
        foreach ([
            'total' => ['الحجوزات', 'إجمالي الطلبات المسجلة', 'bookings'],
            'pending' => ['بانتظار الدفع', 'طلبات تحتاج متابعة', 'clock'],
            'cancelled' => ['الملغاة', 'طلبات أُلغيت', 'close'],
            'paid' => ['المبالغ المدفوعة تجريبيًا', 'ليست تحصيلًا فعليًا', 'wallet'],
        ] as $key => [$label, $hint, $icon]) {
            $responseData['item-rows1'][] = [
                'adminToolsService' => $this->adminToolsService,
                'icon' => $icon ?? null,
                'label' => $label ?? null,
                'travelBookingService' => $this->travelBookingService,
                'siteContextService' => $this->siteContextService,
                'key' => $key ?? null,
                'stats' => $stats ?? null,
                'hint' => $hint ?? null,
            ];
        }
        $responseData['content'] = true;
        return $responseData;
    }

    private function serviceCards(array $stats): array
    {
        $responseData = [];
        foreach ([
            'flights' => [
                'حجوزات الطيران',
                'طلبات على خدمات الطيران',
                'plane',
                ['kind' => 'flight'],
            ],
            'hotels' => [
                'حجوزات الفنادق',
                'طلبات على خدمات الفنادق',
                'hotel',
                ['kind' => 'hotel'],
            ],
            'average_paid' => ['متوسط الحجز المدفوع', 'للحجوزات المدفوعة تجريبيًا', 'wallet', []],
            'paid_rate' => ['معدل الدفع التجريبي', 'من إجمالي الطلبات المسجلة', 'statistics', []],
        ] as $key => [$label, $hint, $icon, $filters]) {
            $itemViewIndex2 = ($itemViewIndex2 ?? -1) + 1;
            $value = in_array($key, ['average_paid'], true) ? $this->travelBookingService->money($stats[$key]) : ($key === 'paid_rate' ? $this->siteContextService->h($stats[$key]).'%' :
                $this->siteContextService->h($stats[$key]));
            $href = $this->siteContextService->url('/admin/bookings', $filters);
            $responseData['item-rows2'][$itemViewIndex2]['box-2'] = [
                'href' => $href ?? null,
                'label' => $label ?? null,
                'adminToolsService' => $this->adminToolsService,
                'icon' => $icon ?? null,
                'value' => $value ?? null,
                'hint' => $hint ?? null,
            ];
        }
        return $responseData;
    }

    private function popularRoutes(Builder $bookingQuery, string $tab): View
    {
        // Reuse the report predicates for popular routes.
        $q = $bookingQuery->selectRaw('o.title,COUNT(*) bookings,SUM(b.total) amount')
            ->where('b.status',
                '<>', 'cancelled')
            ->groupBy('o.id', 'o.title')
            ->orderByDesc('bookings')
            ->limit(10)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $popular = $q->all();
        $responseData = [];
        $responseData['box-4'] = ['adminToolsService' => $this->adminToolsService];
        foreach ($popular as $index => $row) {
            $responseData['row-rows1'][] = [
                'index' => $index ?? null,
                'row' => $row ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['admin-popular-empty'] = [
            'popular' => $popular ?? null,
            'tab' => $tab ?? null,
            'siteContextService' => $this->siteContextService,
            'input' => $this->request,
        ];
        return $this->views->make(
            'admin.change-status.admin-render.panel-6',
            ['sections' => $responseData ?? []],
        );
    }

    public function bookings(): array
    {
        $panels = [];
        $bookingDetailId = $this->siteContextService->queryId('bookings', 'detail');
        if ($bookingDetailId > 0) {
            array_push($panels, ...$this->adminToolsService->adminBookingDetail($bookingDetailId));

            return $panels;
        }
        $responseData = [];
        $responseData['admin-filters'] = ['value' => $this->adminToolsService->adminFilters('bookings')];
        $rows = $this->adminToolsService->adminPageRows($this->adminToolsService->adminBookingQuery(false)
            ->select('b.id', 'b.reference_code', 'b.offer_id', 'b.contact_name', 'b.contact_email',
                'b.contact_phone', 'b.travel_date', 'b.total', 'b.status', 'b.flight_details',
                'o.title', 'o.title_en', 'o.kind')
            ->orderByDesc('b.id'), 'bookings');
        $responseData['list'] = true;
        foreach ($rows as $b) {
            $responseData['b-rows1'][] = [
                'b' => $b ?? null,
                'adminToolsService' => $this->adminToolsService,
                'flightPlansService' => $this->flightPlansService,
                'hotelsService' => $this->hotelsService,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['empty'] = [
            'rows' => $rows ?? null,
            'adminToolsService' => $this->adminToolsService,
        ];
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.panel-7',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function users(): array
    {
        $panels = [];
        $responseData = [];
        $responseData['admin-filters'] = ['value' => $this->adminToolsService->adminFilters('users')];
        $search = '%'.trim(substr((string) ($this->request->query('q') ?? ''), 0, 150))
            .'%';
        $rows = $this->adminToolsService->adminPageRows($this->connection->table('users as u')
            ->select('u.*')
            ->selectSub($this->connection->table('bookings as b')
                ->selectRaw('COUNT(*)')
                ->whereColumn('b.user_id', 'u.id'), 'bookings')
            ->whereRaw('u.name LIKE ? OR u.email LIKE ?', [$search,
                $search])
            ->orderByDesc('u.id'), 'users');
        $responseData['admin-user-grid'] = true;
        foreach ($rows as $u) {
            $name = trim((string) $u['name']);
            $initial = function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1);
            $responseData['u-rows1'][] = [
                'initial' => $initial ?? null,
                'name' => $name ?? null,
                'adminToolsService' => $this->adminToolsService,
                'u' => $u ?? null,
            ];
        }
        $responseData['empty-2'] = [
            'rows' => $rows ?? null,
            'adminToolsService' => $this->adminToolsService,
        ];
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.panel-8',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function calendar(): array
    {
        $panels = [];
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.box-5',
            ['adminToolsService' => $this->adminToolsService]
        );
        foreach ($this->connection->table('offers')
            ->select('id', 'title')
            ->where('kind', 'flight')
            ->orderByRaw('title')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $o) {
            $panels[] = $this->views->make('admin.change-status.admin-render.option', ['o' => $o ??
            null]);
        }
        $responseData = [];
        $responseData['checkline'] = true;
        $rows = $this->adminToolsService->adminPageRows($this->connection->table('flight_dates as d')
            ->join('offers as o', 'o.id', '=', 'd.offer_id')
            ->select('d.*', 'o.title')
            ->orderByDesc('d.travel_date')
            ->orderBy('o.id'), 'calendar');
        $responseData['box-6'] = true;
        foreach ($rows as $r) {
            $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
            $responseData['r-rows1'][$rViewIndex1]['row'] = ['r' => $r ??
            null];
        }
        $responseData['content-3'] = ['adminToolsService' => $this->adminToolsService];
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.panel-11',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function airlines(): array
    {
        return $this->globalAirlinesService->adminGlobalAirlines();
    }

    public function content(): array
    {
        $panels = [];
        $content = $this->siteSettingsService->siteContent();
        $responseData = [];
        $responseData['box-7'] = ['adminToolsService' => $this->adminToolsService];
        foreach ($this->adminToolsService->adminContentLabels() as $key => $label) {
            $labelViewIndex1 = ($labelViewIndex1 ?? -1) + 1;
            $responseData['label-rows1'][$labelViewIndex1]['label'] = [
                'label' => $label ?? null,
                'key' => $key ?? null,
                'content' => $content ?? null,
            ];
        }
        $responseData['btn-2'] = true;
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.panel-12',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function staff(): array
    {
        $this->roleCatalog->synchronize();
        $english = $this->siteContextService->currentLanguage() === 'en';
        $roles = Role::query()->where('guard_name', 'admin')->with('permissions')->orderBy('name')->get();
        $labels = $this->connection->table('admin_role_labels')
            ->pluck($english ? 'name_en' : 'name_ar', 'role_id');
        $staffRoles = $roles->mapWithKeys(fn (Role $role) => [
            $role->id => $labels->get($role->id) ?: $role->name,
        ])->all();
        $superId = $roles->firstWhere('name', 'super-admin')?->id;
        $edit = AdminStaff::with('roles')->find($this->siteContextService->queryId('users', 'edit'));
        $selected = $edit?->role === 'manager' ? $superId : $edit?->roles->first()?->id;
        $canAssign = $this->adminToolsService->adminCan('admin.actions.role_assign.execute');
        $choices = [];
        foreach ($roles as $role) {
            if ($selected == $role->id || ($canAssign && $this->adminToolsService->canGrantStaffRole($role))) {
                $choices[$role->id] = $staffRoles[$role->id];
            }
        }

        $staffQuery = trim(substr((string) $this->request->query('staff_q'), 0, 150));
        $staffRole = (string) $this->request->query('staff_role');
        $staffState = (string) $this->request->query('staff_active');
        $query = AdminStaff::query()->with('roles');
        if ($staffQuery !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$staffQuery.'%')
                ->orWhere('email', 'like', '%'.$staffQuery.'%'));
        }
        if ($staffRole !== '') {
            $query->where(function ($q) use ($staffRole, $superId) {
                $q->where(fn ($staff) => $staff->where('role', '!=', 'manager')
                    ->whereHas('roles', fn ($role) => $role->where('roles.id', (int) $staffRole)));
                if ($staffRole === (string) $superId) {
                    $q->orWhere('role', 'manager');
                }
            });
        }
        if (in_array($staffState, ['0', '1'], true)) {
            $query->where('active', (int) $staffState);
        }
        $staffRows = $query->orderByDesc('id')->get()->all();
        $cards = [];
        foreach ($staffRows as $r) {
            $staffName = trim($r->name);
            $staffInitial = mb_substr($staffName, 0, 1);
            $ids = $r->role === 'manager' ? [$superId] : $r->roles->pluck('id')->all();
            $roleLabel = implode('، ', array_intersect_key($staffRoles, array_flip($ids)))
                ?: ($english ? 'No assigned role' : 'بدون دور مسند');
            $cards[] = compact('r', 'staffName', 'staffInitial', 'roleLabel');
        }

        return [
            $this->views->make('admin.staff.form', compact('choices', 'canAssign', 'selected', 'edit', 'english')
                + ['adminToolsService' => $this->adminToolsService]),
            $this->views->make('admin.staff.directory', compact('cards', 'staffRoles', 'staffQuery', 'staffRole', 'staffState', 'english')
                + ['adminToolsService' => $this->adminToolsService]),
        ];
    }

    public function audit(): array
    {
        $panels = [];
        $auditQuery = trim(substr((string) ($this->request->query('q') ?? ''), 0, 150));
        $auditLike = '%'.$auditQuery.'%';
        $rows = $this->adminToolsService->adminPageRows($this->connection->table('admin_audit')
            ->whereRaw('actor LIKE ? OR action LIKE ? OR target LIKE ? OR details LIKE ?', array_fill(0, 4,
                $auditLike))
            ->orderByDesc('id'), 'audit');
        $responseData = [];
        $responseData['box-10'] = ['adminToolsService' => $this->adminToolsService];
        foreach ($rows as $r) {
            $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
            $responseData['r-rows1'][$rViewIndex1]['admin-audit-entry'] = ['adminToolsService' => $this
                ->adminToolsService, 'r' => $r ?? null];
        }
        $responseData['empty-4'] = [
            'rows' => $rows ?? null,
            'adminToolsService' => $this->adminToolsService,
        ];
        $panels[] = $this->views->make(
            'admin.change-status.admin-render.panel-15',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function missing(): array
    {
        $panels = [];
        $this->response->setStatusCode(404);
        $panels[] = $this->views->make('admin.change-status.admin-render.empty-5');

        return $panels;
    }
}
