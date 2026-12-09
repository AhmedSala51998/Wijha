<?php

namespace App\Services;

use App\Models\AdminStaff;
use Spatie\Permission\Models\Role;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class AdminToolsService
{
    /** @var array<string, bool> */
    private array $permissionDecisionCache = [];

    public function __construct(
        private readonly CatalogTranslations $translations,
        private readonly Response $response,
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly Hasher $hasher,
        private readonly AuthFactory $auth,
        private readonly Gate $gate,
        private readonly TravelBookingService $travelBookingService,
        private readonly FlightPlansService $flightPlansService,
        private readonly HomeSlidesService $homeSlidesService,
        private readonly HotelsService $hotelsService,
        private readonly SiteContextService $siteContextService,
        private readonly TravelSeatsService $travelSeatsService,
        private readonly XlsxExportService $xlsxExportService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminActionPermission(string $action): string
    {
        return $action === 'offer' ? 'offers' : $action;
    }

    public function adminAudit(string $action, string $target, string $details): void
    {
        $actor = 'المدير الرئيسي';
        if (! empty($this->session->get('portal.admin_staff_id'))) {

            $q = $this->connection->table('admin_staff')
                ->select('email')
                ->where('id', $this->session->get('portal.admin_staff_id'))
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $actor = (string) (array_values($q->first(null, []))[0] ?? false);
        }
        $this->connection->table('admin_audit')
            ->insert([
                'actor' => $actor,
                'action' => $action,
                'target' => $target,
                'details' => $details,
            ]);
    }

    public function adminBookingDetail(int $id): array
    {
        $panels = [];

        $q = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->leftJoin('payments as p', 'p.booking_id', '=', 'b.id')
            ->selectRaw('b.*,o.title,o.kind,o.city_from,o.city_to,p.method,p.status '
            .'payment_status,p.paid_at')
            ->where('b.id', $id)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $b = $q->first(null, false);
        if (! $b) {
            $this->response->setStatusCode(404);
            $panels[] = 'الطلب غير موجود.';

            return $panels;
        }

        $q = $this->connection->table('passengers')
            ->where('booking_id', $id)
            ->orderByRaw('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $passengers = $q->all();
        if ((($this->request->query('print') ?? null) !== null)) {
            $flight = $b['kind'] === 'flight';
            $responseData = [];
            $responseData['toolbar'] = [
                'siteContextService' => $this->siteContextService,
                'b' => $b ?? null,
                'flight' => $flight ?? null,
                'flightPlansService' => $this->flightPlansService,
                'travelSeatsService' => $this->travelSeatsService,
                'hotelsService' => $this->hotelsService,
            ];
            foreach ($passengers as $i => $person) {
                $responseData['person-rows1'][] = [
                    'i' => $i ?? null,
                    'person' => $person ?? null,
                    'flight' => $flight ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['grid'] = [
                'b' => $b ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
            $panels[] = $this->views->make(
                'admin.tools.admin-booking-detail.panel-2',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }
        $responseData = [];
        $responseData['admin-booking-detail'] = [
            'adminIcon' => $this->adminIcon(...),
            'b' => $b ?? null,
            'travelBookingService' => $this->travelBookingService,
            'adminStatus' => $this->adminStatus(...),
            'flightPlansService' => $this->flightPlansService,
            'travelSeatsService' => $this->travelSeatsService,
            'hotelsService' => $this->hotelsService,
            'passengers' => $passengers ?? null,
        ];
        foreach ($passengers as $i => $r) {
            $responseData['r-rows1'][] = ['i' => $i ?? null, 'r' => $r ?? null];
        }
        $responseData['admin-booking-actions'] = [
            'adminCan' => $this->adminCan(...),
            'adminStatusForm' => $this->adminStatusForm(...),
            'b' => $b ?? null,
            'id' => $id ?? null,
            'adminIcon' => $this->adminIcon(...),
        ];
        $panels[] = $this->views->make(
            'admin.tools.admin-booking-detail.panel-3',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function adminBookingQuery(bool $withPayment = true): Builder
    {
        $where = ['1=1'];
        $args = [];
        $search = trim(substr((string) ($this->request->query('q') ?? ''), 0, 150));
        if ($search !== '') {
            $where[] = ('(b.reference_code LIKE ? OR b.contact_name LIKE ? OR '
                .'b.contact_email LIKE ? ')
                .'OR o.title LIKE ?)';
            array_push($args, ...array_fill(0, 4, '%'.$search.'%'));
        }
        if (in_array(
            $this->request->query('status') ?? '',
            ['pending_payment', 'paid', 'paid_demo', 'company_credit', 'cancelled'],
            true
        )) {
            $where[] = 'b.status=?';
            $args[] = $this->request->query('status');
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $op) {
            if ($this->siteContextService->validDate((string) ($this->request->query($key) ?? ''))) {
                $where[] = 'b.travel_date '.$op.' ?';
                $args[] = $this->request->query($key);
            }
        }
        if (in_array($this->request->query('kind') ?? '', ['flight', 'hotel'], true)) {
            $where[] = 'o.kind=?';
            $args[] = $this->request->query('kind');
        }
        foreach (['created_from' => '>=', 'created_to' => '<'] as $key => $op) {
            if ($this->siteContextService->validDate((string) ($this->request->query($key) ?? ''))) {
                $where[] = 'b.created_at '.$op.' ?';
                $args[] = $key === 'created_to' ? date('Y-m-d', strtotime((string) $this->request->query($key).
                    ' +1 day')) : $this->request->query($key);
            }
        }
        if ($this->siteContextService->queryId('users', 'customer') > 0) {
            $where[] = 'b.user_id=?';
            $args[] = $this->siteContextService->queryId('users', 'customer');
        }

        $query = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id');
        if ($withPayment) {
            $query->leftJoin('payments as p', 'p.booking_id', '=', 'b.id');
        }

        return $query->whereRaw(implode(' AND ', $where), $args);
    }

    public function adminCan(string $permission): bool
    {
        if (array_key_exists($permission, $this->permissionDecisionCache)) {
            return $this->permissionDecisionCache[$permission];
        }
        $staff = $this->auth->guard('admin')->user();

        return $this->permissionDecisionCache[$permission] = $this->gate
            ->forUser($staff)
            ->allows('admin-permission', $permission);
    }

    public function adminContentLabels(): array
    {
        return [
            'home_eyebrow_ar' => 'عبارة أعلى الرئيسية بالعربية',
            'home_title_ar' => 'عنوان الرئيسية بالعربية',
            'home_accent_ar' => 'تكملة العنوان بالعربية',
            'home_description_ar' => 'وصف الرئيسية بالعربية',
            'home_eyebrow_en' => 'عبارة أعلى الرئيسية بالإنجليزية',
            'home_title_en' => 'العنوان بالإنجليزية',
            'home_accent_en' => 'تكملة العنوان بالإنجليزية',
            'home_description_en' => 'الوصف بالإنجليزية',
        ];
    }

    public function adminDonutChart(
        string $eyebrow,
        string $title,
        string $note,
        string $icon,
        array $items,
        int $total,
    ): string {
        $safeTotal = max(1, $total);
        $offset = 0.0;
        $viewData = [];
        $viewData['box'] = [
            'eyebrow' => $eyebrow ?? null,
            'title' => $title ?? null,
            'note' => $note ?? null,
            'adminIcon' => $this->adminIcon(...),
            'icon' => $icon ?? null,
        ];
        foreach ($items as $item) {
            $count = max(0, (int) ($item['count'] ?? 0));
            $percent = min(100, max(0, $count / $safeTotal * 100));
            $dash = number_format($percent, 2, '.', '');
            $gap = number_format(max(0, 100 - $percent), 2, '.', '');
            $dashOffset = number_format(-$offset, 2, '.', '');
            $label = (string) ($item['label'] ?? '');
            $href = $this->siteContextService->h((string) ($item['href'] ?? '/admin/statistics'));
            $class = $this->siteContextService->h((string) ($item['class'] ?? ''));
            $viewData['item-rows1'][] = [
                'class' => $class ?? null,
                'href' => $href ?? null,
                'label' => $label ?? null,
                'count' => $count ?? null,
                'dash' => $dash ?? null,
                'gap' => $gap ?? null,
                'dashOffset' => $dashOffset ?? null,
            ];
            $offset += $percent;
        }
        $viewData['admin-donut-center'] = ['total' => $total ?? null];
        foreach ($items as $item) {
            $label = (string) ($item['label'] ?? '');
            $count = (int) ($item['count'] ?? 0);
            $href = $this->siteContextService->h((string) ($item['href'] ?? '/admin/statistics'));
            $class = $this->siteContextService->h((string) ($item['class'] ?? ''));
            $viewData['item-rows2'][] = [
                'href' => $href ?? null,
                'class' => $class ?? null,
                'label' => $label ?? null,
                'count' => $count ?? null,
            ];
        }

        return $this->views->make('admin.tools.admin-donut-chart.content', [
            'bodySections' => $viewData ?? [],
            'english' => $this->siteContextService->currentLanguage() === 'en',
        ])->render();
    }

    public function adminExport(): never
    {
        $this->adminRequire('bookings');
        $q = $this->adminBookingQuery()
            ->select('b.reference_code', 'o.title', 'b.contact_name',
                'b.contact_email', 'b.travel_date', 'b.guests', 'b.total', 'b.status',
                'p.status as payment_status')
            ->orderByDesc('b.id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $this->xlsxExportService->adminDownloadXlsx(
            'wijha-bookings.xlsx',
            'تقرير الحجوزات',
            [
                'المرجع',
                'العرض',
                'العميل',
                'البريد',
                'تاريخ السفر',
                'المسافرون',
                'المبلغ ر.س',
                'حالة الحجز',
                'حالة الدفع',
            ],
            $q->map(static fn (array $row): array => array_values($row))->all(),
            [5, 6],
            'تصدير الحجوزات',
            false
        );
    }

    public function adminFilters(string $tab): string
    {
        $viewData = [];
        $viewData['admin-filter'] = ['tab' => $tab ?? null, 'input' => $this->request];
        if (in_array($tab, ['bookings', 'reports'], true)) {
            $viewData['label'] = true;
            foreach ([
                'pending_payment' => 'بانتظار الدفع',
                'paid' => 'مدفوع بالبطاقة',
                'paid_demo' => 'دفع تجريبي',
                'company_credit' => 'على حساب العميل',
                'cancelled' => 'ملغي',
            ] as $v => $t) {
                $viewData['t-rows1'][] = ['v' => $v ?? null, 'input' => $this->request, 't' => $t ?? null];
            }
            $viewData['content'] = true;
            foreach (['from' => 'من تاريخ السفر', 'to' => 'إلى تاريخ السفر'] as $v => $t) {
                $viewData['t-rows2'][] = ['t' => $t ?? null, 'v' => $v ?? null, 'input' => $this->request];
            }
            $viewData['label-3'] = ['input' => $this->request];
            foreach ([
                'created_from' => 'إنشاء الطلب من',
                'created_to' => 'إنشاء الطلب إلى',
            ] as $v => $t) {
                $viewData['t-rows3'][] = ['t' => $t ?? null, 'v' => $v ?? null, 'input' => $this->request];
            }
        }

        return $this->views->make(
            'admin.tools.admin-filters.btn',
            ['bodySections' => $viewData ?? [], 'tab' => $tab ?? null]
        )->render();
    }

    public function adminIcon(string $name): string
    {
        $icons = [
            'dashboard' => 'admin.tools.admin-icon.rect',
            'bookings' => 'admin.tools.admin-icon.rect-2',
            'offers' => 'admin.tools.admin-icon.path',
            'calendar' => 'admin.tools.admin-icon.rect-3',
            'hotel' => 'admin.tools.admin-icon.path-2',
            'payments' => 'admin.tools.admin-icon.rect-6',
            'accounting' => 'admin.tools.admin-icon.path-3',
            'reports' => 'admin.tools.admin-icon.path-4',
            'statistics' => 'admin.tools.admin-icon.path-5',
            'pricing' => 'admin.tools.admin-icon.path-6',
            'users' => 'admin.tools.admin-icon.path-7',
            'airline' => 'admin.tools.admin-icon.path-8',
            'staff' => 'admin.tools.admin-icon.circle',
            'audit' => 'admin.tools.admin-icon.circle-2',
            'content' => 'admin.tools.admin-icon.rect-4',
            'slides' => 'admin.tools.admin-icon.rect-5',
            'faq' => 'admin.tools.admin-icon.circle-3',
            'services' => 'admin.tools.admin-icon.path-9',
            'plane' => 'admin.tools.admin-icon.path-10',
            'takeoff' => 'admin.tools.admin-icon.path-11',
            'wallet' => 'admin.tools.admin-icon.rect-6',
            'pie' => 'admin.tools.admin-icon.path-12',
            'clock' => 'admin.tools.admin-icon.circle-2',
            'lock' => 'admin.tools.admin-icon.rect-7',
            'mail' => 'admin.tools.admin-icon.rect-8',
            'retry' => 'admin.tools.admin-icon.path-13',
            'logout' => 'admin.tools.admin-icon.path-14',
            'close' => 'admin.tools.admin-icon.path-15',
            'trash' => 'admin.tools.admin-icon.path-16',
            'chevron' => 'admin.tools.admin-icon.path-17',
            'upload' => 'admin.tools.admin-icon.path-18',
            'plus' => 'admin.tools.admin-icon.path-19',
            'moon' => 'admin.tools.admin-icon.path-20',
            'sun' => 'admin.tools.admin-icon.circle-4',
        ];

        return $this->views->make(
            'admin.tools.admin-icon.ui-icon',
            ['iconView' => $icons[$name] ?? $icons['dashboard']],
        )->render();
    }

    public function adminNavigation(string $active): string
    {
        $viewData = [];
        $viewData['admin-sidebar'] = true;
        $groups = [
            'الرئيسية' => ['dashboard' => 'نظرة عامة'],
            'الحجوزات والمخزون' => [
                'bookings' => 'الحجوزات',
                'offers' => 'العروض',
                'calendar' => 'تقويم الرحلات',
                'hotels' => 'الفنادق والغرف',
            ],
            'المال والأعمال' => [
                'accounting' => 'المحاسبة',
                'payments' => 'طرق الدفع',
                'statistics' => 'الإحصائيات',
                'reports' => 'التقارير',
                'pricing' => 'التسعير والأمتعة',
            ],
            'إدارة النظام' => [
                'roles' => 'الأدوار والصلاحيات',
                'users' => 'العملاء',
                'airlines' => 'شركات الطيران',
                'staff' => 'الموظفون',
                'audit' => 'سجل التعديلات',
                'content' => 'محتوى الرئيسية',
                'slides' => 'شرائح الرئيسية',
                'faq' => 'الأسئلة الشائعة',
                'services' => 'الخدمات والتطوير',
            ],
        ];
        $english = $this->siteContextService->currentLanguage() === 'en';
        $groupLabelsEn = [
            'الرئيسية' => 'Home',
            'الحجوزات والمخزون' => 'Bookings & inventory',
            'المال والأعمال' => 'Finance & business',
            'إدارة النظام' => 'System management',
        ];
        $itemLabelsEn = [
            'dashboard' => 'Overview', 'bookings' => 'Bookings', 'offers' => 'Offers',
            'calendar' => 'Travel calendar', 'hotels' => 'Hotels & rooms',
            'accounting' => 'Accounting', 'payments' => 'Payment methods',
            'statistics' => 'Statistics', 'reports' => 'Reports', 'pricing' => 'Pricing & baggage',
            'users' => 'Customers', 'airlines' => 'Airlines', 'staff' => 'Staff',
            'audit' => 'Audit log', 'content' => 'Homepage content', 'slides' => 'Homepage slides',
            'faq' => 'FAQs', 'services' => 'Services & development',
            'roles' => 'Roles & permissions',
        ];
        foreach ($groups as $label => $items) {
            $itemsViewIndex1 = ($itemsViewIndex1 ?? -1) + 1;
            $viewData['items-rows1'][$itemsViewIndex1]['admin-menu-group'] = [
                'label' => $english ? ($groupLabelsEn[$label] ?? $label) : $label,
            ];
            foreach ($items as $key => $title) {
                if (! $this->adminCan($this->adminTabPermission($key))) {
                    continue;
                }
                $icon = [
                    'dashboard' => 'dashboard',
                    'roles' => 'lock',
                    'bookings' => 'bookings',
                    'offers' => 'offers',
                    'calendar' => 'calendar',
                    'hotels' => 'hotel',
                    'payments' => 'payments',
                    'accounting' => 'accounting',
                    'reports' => 'reports',
                    'statistics' => 'statistics',
                    'pricing' => 'pricing',
                    'users' => 'users',
                    'airlines' => 'airline',
                    'staff' => 'staff',
                    'audit' => 'audit',
                    'content' => 'content',
                    'slides' => 'slides',
                    'faq' => 'faq',
                    'services' => 'services',
                ][$key] ?? 'dashboard';
                $viewData['items-rows1'][$itemsViewIndex1]['title-rows2'][] = [
                    'key' => $key ?? null,
                    'active' => $active ?? null,
                    'siteContextService' => $this->siteContextService,
                    'adminIcon' => $this->adminIcon(...),
                    'icon' => $icon ?? null,
                    'href' => match ($key) {
                        'payments' => '/admin/payments',
                        'roles' => '/admin/roles',
                        default => null,
                    },
                    'title' => $english ? ($itemLabelsEn[$key] ?? $title) : ($title ?? null),
                ];
            }
            $viewData['items-rows1'][$itemsViewIndex1]['content'] = true;
        }

        return $this->views->make(
            'admin.tools.admin-navigation.admin-sidebar-note',
            ['bodySections' => $viewData ?? []]
        )->render();
    }

    public function adminOffers(): array
    {
        $term = trim(substr((string) ($this->request->query('q') ?? ''), 0, 150));
        $query = $this->connection->table('offers')
            ->select('id', 'title', 'title_en', 'price', 'active', 'kind', 'seat_capacity')
            ->when($term !== '', fn (Builder $query) => $query->whereRaw(
                'title LIKE ? OR city_from LIKE ? OR city_to LIKE ? OR title_en LIKE ? OR city_from_en LIKE ? OR city_to_en LIKE ?',
                array_fill(0, 6, '%'.$term.'%'),
            ))
            ->orderByDesc('id');

        return $this->adminPageRows($query, 'offers');
    }

    public function adminPageRows(Builder $query, string $tab): array
    {
        $total = (clone $query)->count();
        $pages = max(1, (int) ceil($total / 20));
        $page = max(1, min($pages, (int) ($this->request->query('p') ?? 1)));
        $adminPagerValues = $this->request->attributes->get('admin_pager', []);
        $adminPagerValues[$tab] = [$page, $pages, $total];
        $this->request->attributes->set('admin_pager', $adminPagerValues);
        $q = $query->forPage($page, 20)
            ->get()->map(static fn (object $row): array => (array) $row);

        return $q->all();
    }

    public function adminPager(string $tab): string
    {
        [$page, $pages, $total] = $this->request->attributes->get('admin_pager')[$tab] ?? [1, 1, 0];
        $filters = $this->request->query();
        unset($filters['p']);
        $start = $total > 0 ? ($page - 1) * 20 + 1 : 0;
        $end = min($page * 20, $total);
        $en = $this->siteContextService->currentLanguage() === 'en';
        $viewData = [];
        $viewData['muted'] = [
            'en' => $en ?? null,
            'start' => $start ?? null,
            'end' => $end ?? null,
            'total' => $total ?? null,
        ];
        if ($pages < 2) {
            return $this->views->make(
                'admin.tools.admin-pager.out',
                ['sections' => $viewData ?? []],
            )->render();
        }
        $viewData['pagination'] = ['en' => $en ?? null];
        foreach (range(max(1, $page - 2), min($pages, $page + 2)) as $number) {
            $query = array_merge($filters, ['p' => $number]);
            $viewData['number-rows1'][] = [
                'siteContextService' => $this->siteContextService,
                'path' => '/admin/'.str_replace('_', '-', $tab),
                'query' => $query ?? null,
                'number' => $number ?? null,
                'page' => $page ?? null,
            ];
        }

        return $this->views->make('admin.tools.admin-pager.content-2', ['sections' => $viewData ?? []])->render();
    }

    public function adminRenderStatistics(): array
    {
        $english = $this->siteContextService->currentLanguage() === 'en';
        $panels = [];
        $q = $this->connection->table('bookings as b')
            ->selectRaw('DATE_FORMAT(b.created_at,\'%Y-%m\') period,COUNT(*) '
            .'bookings,COALESCE(SUM(CASE WHEN b.status=\'paid\' THEN b.total '
            .'ELSE 0 END),0) paid,COALESCE(SUM(b.status=\'pending_payment\'),0) '
            .'pending,COALESCE(SUM(b.status=\'paid\'),0) '
            .'paid_count,COALESCE(SUM(b.status=\'cancelled\'),0) cancelled')
            ->whereRaw('b.created_at>=DATE_SUB(CURDATE(),INTERVAL 5 MONTH)')
            ->groupByRaw('period')
            ->orderByRaw('period')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $monthly = $q->all();
        $byMonth = [];
        foreach ($monthly as $row) {
            $byMonth[$row['period']] = $row;
        }
        $periods = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = new \DateTimeImmutable('first day of this month');
            $date = $date->modify('-'.$i.' months');
            $key = $date->format('Y-m');
            $periods[] = [
                'key' => $key,
                'label' => $date->format('m/Y'),
                'bookings' => (int) ($byMonth[$key]['bookings'] ?? 0),
                'paid' => (float) ($byMonth[$key]['paid'] ?? 0),
                'pending' => (int) ($byMonth[$key]['pending'] ?? 0),
                'paid_count' => (int) ($byMonth[$key]['paid_count'] ?? 0),
                'cancelled' => (int) ($byMonth[$key]['cancelled'] ?? 0),
            ];
        }
        $maxBookings = max(1, ...array_column($periods, 'bookings'));
        $maxPaid = max(1, ...array_column($periods, 'paid'));
        $responseData = [];
        $responseData['admin-stat-charts'] = ['adminIcon' => $this->adminIcon(...)];
        foreach ($periods as $period) {
            $height = min(100, max(4, (int) round($period['bookings'] / $maxBookings * 100)));
            $start = $period['key'].'-01';
            $end = (new \DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
            $href = $this->siteContextService->url(
                '/admin/bookings', [ 'created_from' => $start, 'created_to' => $end]
            );
            $title = $english
                ? 'Month '.$period['label'].' · Total '.$period['bookings'].' · Demo-paid '
                    .$period['paid_count'].' · Pending '.$period['pending'].' · Cancelled '.$period['cancelled']
                : 'الشهر '.$period['label'].' · إجمالي '
                    .$period['bookings'].' · مدفوع تجريبيًا '.$period['paid_count'].' · بانتظار الدفع '
                    .$period['pending'].' · ملغى '.$period['cancelled'];
            $responseData['period-rows1'][] = [
                'href' => $href ?? null,
                'title' => $title ?? null,
                'height' => $height ?? null,
                'period' => $period ?? null,
            ];
        }
        $responseData['box'] = ['adminIcon' => $this->adminIcon(...)];
        foreach ($periods as $period) {
            $width = min(100, max(0, (int) round($period['paid'] / $maxPaid * 100)));
            $start = $period['key'].'-01';
            $end = (new \DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
            $href = $this->siteContextService->url(
                '/admin/bookings', [
                    'created_from' => $start,
                    'created_to' => $end,
                    'status' => 'paid_demo',
                ]
            );
            $responseData['period-rows2'][] = [
                'href' => $href ?? null,
                'period' => $period ?? null,
                'travelBookingService' => $this->travelBookingService,
                'width' => $width ?? null,
            ];
        }
        $responseData['content'] = true;
        $panels[] = $this->views->make(
            'admin.tools.admin-render-statistics.panel',
            ['sections' => $responseData ?? [], 'english' => $english],
        );
        $types = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->selectRaw('o.kind,COUNT(*) amount')
            ->groupByRaw('o.kind')
            ->get()
            ->map(static fn (object $row): array => (array) $row)->mapWithKeys(static fn (array $row): array => [array_values($row)[0] => array_values($row)[1]])->all();
        $typeTotal = max(1, (int) ($types['flight'] ?? 0) + (int) ($types['hotel'] ?? 0));
        $flights = (int) ($types['flight'] ?? 0);
        $hotels = (int) ($types['hotel'] ?? 0);
        $flightUrl = $this->siteContextService->h(
            $this->siteContextService->url('/admin/bookings', [ 'kind' => 'flight'])
        );
        $hotelUrl = $this->siteContextService->h(
            $this->siteContextService->url('/admin/bookings', [ 'kind' => 'hotel'])
        );
        $panels[] = $this->views->make(
            'admin.tools.admin-render-statistics.box-2',
            [
                'adminIcon' => $this->adminIcon(...),
                'flights' => $flights ?? null,
                'typeTotal' => $typeTotal ?? null,
                'flightUrl' => $flightUrl ?? null,
                'hotels' => $hotels ?? null,
                'hotelUrl' => $hotelUrl ?? null,
                'english' => $english,
            ]
        );
        $statusCounts = ['pending_payment' => 0, 'paid' => 0, 'paid_demo' => 0, 'company_credit' => 0, 'cancelled' => 0];
        $statusLabels = $english ? [
            'pending_payment' => 'Pending payment',
            'paid' => 'Paid by card',
            'paid_demo' => 'Demo paid',
            'company_credit' => 'Company credit',
            'cancelled' => 'Cancelled',
        ] : [
            'pending_payment' => 'بانتظار الدفع',
            'paid' => 'مدفوع بالبطاقة',
            'paid_demo' => 'مدفوع تجريبيًا',
            'company_credit' => 'على حساب العميل',
            'cancelled' => 'ملغي',
        ];
        $statusColors = [
            'pending_payment' => 'pending',
            'paid' => 'paid',
            'paid_demo' => 'paid',
            'company_credit' => 'credit',
            'cancelled' => 'cancelled',
        ];
        $q = $this->connection->table('bookings')
            ->selectRaw('status,COUNT(*) total')
            ->groupByRaw('status')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        foreach ($q as $row) {
            if (isset($statusCounts[$row['status']])) {
                $statusCounts[$row['status']] = (int) $row['total'];
            }
        }
        $statusTotal = max(1, array_sum($statusCounts));
        $responseData = [];
        $responseData['box-3'] = ['adminIcon' => $this->adminIcon(...)];
        foreach ($statusCounts as $key => $count) {
            $responseData['count-rows1'][] = [
                'statusColors' => $statusColors ?? null,
                'key' => $key ?? null,
                'count' => $count ?? null,
                'statusTotal' => $statusTotal ?? null,
                'siteContextService' => $this->siteContextService,
                'statusLabels' => $statusLabels ?? null,
            ];
        }
        $responseData['admin-type-legend'] = true;
        foreach ($statusCounts as $key => $count) {
            $responseData['count-rows2'][] = [
                'siteContextService' => $this->siteContextService,
                'key' => $key ?? null,
                'statusColors' => $statusColors ?? null,
                'statusLabels' => $statusLabels ?? null,
                'count' => $count ?? null,
            ];
        }
        $responseData['admin-donut-grid'] = [
            'adminDonutChart' => $this->adminDonutChart(...),
            'siteContextService' => $this->siteContextService,
            'flights' => $flights ?? null,
            'hotels' => $hotels ?? null,
            'statusLabels' => $statusLabels ?? null,
            'statusCounts' => $statusCounts ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.tools.admin-render-statistics.panel-3',
            ['sections' => $responseData ?? [], 'english' => $english],
        );

        return $panels;
    }

    public function adminRequire(string $permission): void
    {
        if (! $this->adminCan($permission)) {
            $this->response->setStatusCode(403);
            throw new HttpResponseException($this->response->setContent('ليس لديك صلاحية لهذا الإجراء.'));
        }
    }

    public function adminRole(): string
    {
        return (string) ($this->auth->guard('admin')->user()?->role ?? '');
    }

    public function saveSchedule(): never
    {
        $this->runAdminWrite(function (): void {
            $id = (int) ($this->request->post('offer_id') ?? 0);
            $date = (string) ($this->request->post('travel_date') ?? '');
            $price = trim((string) ($this->request->post('price') ?? ''));
            $cap = trim((string) ($this->request->post('capacity') ?? ''));
            if (! $this->siteContextService->validDate($date) || $date < date('Y-m-d')
                || $price !== ''
                    && (! is_numeric($price) || (float) $price <= 0 || (float) $price > 10000000)
                || $cap !== '' && (! ctype_digit($cap) || (int) $cap > 900)) {
                throw new \DomainException('راجع التاريخ والسعر والسعة.');
            }
            $this->connection->beginTransaction();

            $q = $this->connection->table('offers')
                ->where('id', $id)
                ->where('kind', 'flight')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $o = $q->first(null, false);
            if (! $o) {
                throw new \DomainException('الرحلة غير موجودة.');
            }

            $q = $this->connection->table('booking_flight_legs as l')
                ->join('bookings as b', 'b.id', '=', 'l.booking_id')
                ->selectRaw('COALESCE(SUM(l.seat_count),0)')
                ->where('l.offer_id', $id)
                ->where('l.travel_date', $date)
                ->whereRaw('(b.status IN (\'paid\',\'paid_demo\',\'company_credit\') OR '
                    .'(b.status=\'pending_payment\' AND (b.hold_expires_at IS NULL OR '
                    .'b.hold_expires_at>NOW())))')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $used = (int) (array_values($q->first(null, []))[0] ?? false);
            $effective = $cap === '' ? (int) $o['seat_capacity'] : (int) $cap;
            if ($used > $effective) {
                throw new \DomainException('السعة أقل من المقاعد المحجوزة في هذا اليوم.');
            }
            if ((($this->request->post('remove') ?? null) !== null)) {
                if ($used > (int) $o['seat_capacity']) {
                    throw new \DomainException('السعة الأساسية لا تكفي للحجوزات الحالية.');
                }
                $this->connection->table('flight_dates')
                    ->where('offer_id', $id)
                    ->where('travel_date', $date)
                    ->delete();
            } else {
                $this->connection->table('flight_dates')
                    ->upsert([
                        'offer_id' => $id,
                        'travel_date' => $date,
                        'price' => $price === '' ? null : $price,
                        'capacity' => $cap === '' ? null : $cap,
                        'closed' => (($this->request->post('closed') ?? null) !== null) ? 1 : 0,
                    ], ['offer_id', 'travel_date'], [
                        'price',
                        'capacity',
                        'closed',
                    ]);
            }
            $this->adminAudit('schedule', $id.'|'.$date, 'تحديث إعدادات اليوم');
            $this->connection->commit();
            
        }, 'calendar');
    }
    public function saveAirline(): never
    {
        $this->runAdminWrite(function (): void {
            $code = strtoupper(trim((string) ($this->request->post('code') ?? '')));
            $name = trim((string) ($this->request->post('name') ?? ''));
            $color = (string) ($this->request->post('color') ?? '');
            $logo = trim((string) ($this->request->post('logo_url') ?? ''));
            if (! preg_match('/^[A-Z0-9]{2,16}$/', $code) || mb_strlen($name) < 2
                || mb_strlen($name) > 120
                || ! preg_match('/^#[a-fA-F0-9]{6}$/', $color)
                || $logo !== ''
                    && (! filter_var($logo, FILTER_VALIDATE_URL)
                        || ! str_starts_with($logo, 'https://')
                        || strlen($logo) > 500)) {
                throw new \DomainException('راجع بيانات شركة الطيران.');
            }
            $previous = $this->connection->table('airline_catalog')->where('code', $code)->first();
            $this->connection->table('airline_catalog')
                ->upsert([
                    'code' => $code,
                    'name' => $name,
                    'name_en' => $this->translations->forWrite(
                        $name, $this->request->post('name_en'), $previous->name ?? null, $previous->name_en ?? null,
                    ),
                    'color' => $color,
                    'logo_url' => $logo ?: null,
                ], ['code'], [
                    'name',
                    'name_en',
                    'color',
                    'logo_url',
                ]);
            if ((($this->request->post('airline_enabled_present') ?? null) !== null)) {
                $this->connection->table('airline_catalog')
                    ->where('code', $code)
                    ->update([
                        'enabled' => (($this->request->post('enabled') ?? null) !== null) ? 1 : 0,
                        'country_en' => $this->translations->forWrite(
                            trim((string) $this->request->post('country')), $this->request->post('country_en'),
                            $previous->country ?? null, $previous->country_en ?? null,
                        ),
                        'country' => mb_substr(trim((string) ($this->request->post('country') ?? '')), 0,
                            120),
                    ]);
            }
            $this->adminAudit('airline', $code, 'حفظ شركة الطيران');
            
        }, 'airlines');
    }
    public function saveContent(): never
    {
        $this->runAdminWrite(function (): void {
            $values = [];
            foreach ($this->adminContentLabels() as $key => $label) {
                $value = trim((string) ($this->request->post($key) ?? ''));
                if (mb_strlen($value) > 500) {
                    throw new \DomainException('النص أطول من الحد المسموح.');
                }
                $values[$key] = $value;
            }
            $this->connection->beginTransaction();
            foreach ($values as $key => $value) {
                $this->connection->table('site_content')
                    ->upsert([
                        'content_key' => $key,
                        'content_value' => $value,
                    ], ['content_key'], [
                        'content_value',
                    ]);
            }
            foreach (['ar', 'en'] as $language) {

                $q = $this->connection->table('site_content')
                    ->select('content_value')
                    ->where('content_key', 'home_slides_'.$language)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $raw = (array_values($q->first(null, []))[0] ?? false);
                if ($raw !== false) {
                    $slides = json_decode($raw, true);
                    if (is_array($slides) && $slides) {
                        $defaults = $this->homeSlidesService->defaultHomeSlides($language === 'en');
                        foreach (['eyebrow', 'title', 'accent', 'description'] as $pos => $field) {
                            $slides[0][$pos] = $values['home_'.$field.'_'.$language] ?: $defaults[0][$pos];
                        }
                        $this->connection->table('site_content')
                            ->where('content_key', 'home_slides_'.$language)
                            ->update([
                                'content_value' => json_encode($slides, JSON_UNESCAPED_UNICODE |
                                    JSON_THROW_ON_ERROR),
                            ]);
                    }
                }
            }
            $this->adminAudit('content', 'home', 'تحديث محتوى الرئيسية');
            $this->connection->commit();
            
        }, 'content');
    }
    public function canGrantStaffRole(Role $role): bool
    {
        $actor = $this->auth->guard('admin')->user();

        return $actor->isRootAdministrator() || ($role->name !== 'super-admin'
            && $role->permissions->every(fn ($permission) => $actor->mayAccess($permission->name)));
    }

    public function saveStaff(): never
    {
        $this->runAdminWrite(function (): void {
            $id = (int) ($this->request->post('id') ?? 0);
            $name = trim((string) ($this->request->post('name') ?? ''));
            $email = trim((string) ($this->request->post('email') ?? ''));
            $roleId = filter_var($this->request->post('role_id'), FILTER_VALIDATE_INT);
            $password = (string) ($this->request->post('password') ?? '');
            $active = (($this->request->post('active') ?? null) !== null) ? 1 : 0;
            if (mb_strlen($name) < 2 || mb_strlen($name) > 150
                || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 190
                || ($id === 0 || $password !== '')
                    && (strlen($password) < 12 || strlen($password) > 72)) {
                throw new \DomainException('راجع البيانات. كلمة المرور من 12 إلى 72 حرفًا.');
            }
            $this->connection->transaction(function () use ($id, $name, $email, $active, $password, $roleId): void {
                $staff = $id ? AdminStaff::query()->lockForUpdate()->find($id) : new AdminStaff();
                if (! $staff) {
                    throw new \DomainException('الموظف غير موجود.');
                }

                $actor = $this->auth->guard('admin')->user();
                if ($id && ! $actor->isRootAdministrator() && ($staff->isRootAdministrator()
                    || ! $staff->getAllPermissions()->every(fn ($permission) => $actor->mayAccess($permission->name)))) {
                    throw new \DomainException('لا تملك صلاحية تعديل هذا الحساب.');
                }
                $canAssign = $this->adminCan('admin.actions.role_assign.execute');
                $role = $roleId ? Role::query()->where('guard_name', 'admin')->lockForUpdate()->find($roleId) : null;
                if ((! $canAssign && (! $id || $roleId)) || ($canAssign && (! $role || ! $this->canGrantStaffRole($role)))) {
                    throw new \DomainException('اختر دورًا صالحًا تملك صلاحية إسناده.');
                }
                $currentRole = $staff->role === 'manager' ? 'super-admin' : ($id ? $staff->roles->first()?->name : null);
                if ($id && $id === (int) $actor->id && (! $active || ($role && $role->name !== $currentRole))) {
                    throw new \DomainException('لا يمكنك تعطيل نفسك أو تغيير دورك.');
                }

                $staff->name = $name;
                $staff->email = $email;
                $staff->active = $active;
                if ($password !== '') {
                    $staff->password_hash = $this->hasher->make($password);
                }
                if ($role) {
                    // Keep legacy readers compatible without granting manager access to custom roles.
                    $staff->role = match ($role->name) {
                        'bookings', 'catalog', 'accounting', 'viewer' => $role->name,
                        'super-admin' => $staff->role === 'manager' ? 'manager' : 'viewer',
                        default => 'viewer',
                    };
                }
                $staff->save();
                if ($role) {
                    $staff->syncRoles([$role]);
                }
                $this->adminAudit('staff', (string) $staff->id, 'حفظ حساب موظف');
            });
        }, 'staff');
    }

    private function runAdminWrite(callable $operation, string $target): never
    {
        try {
            $operation();
            $this->siteContextService->flash('تم حفظ التعديلات.');
        } catch (\DomainException $e) {
            if ($this->connection->transactionLevel()) {
                $this->connection->rollBack();
            }
            $this->siteContextService->flash($e->getMessage());
        } catch (QueryException $e) {
            if ($this->connection->transactionLevel()) {
                $this->connection->rollBack();
            }
            if ($e->getCode() === '23000') {
                $this->siteContextService->flash('البريد مستخدم في حساب آخر.');
            } else {
                throw $e;
            }
        }
        $this->travelBookingService->redirect('/admin/'.$target);
    }

    public function adminStatus(string $s): string
    {
        if ($s === 'company_credit') {
            return $this->siteContextService->currentLanguage() === 'en' ? 'Company credit' : 'على حساب العميل';
        }
        return [
            'pending_payment' => 'بانتظار الدفع',
            'paid' => 'مدفوع بالبطاقة',
            'paid_demo' => 'دفع تجريبي',
            'company_credit' => 'على حساب العميل',
            'cancelled' => 'ملغي',
        ][$s] ?? $s;
    }

    public function adminStatusForm(array $b): string
    {
        $viewData = [];
        $viewData['status-form'] = ['adminTokenForm' => $this->adminTokenForm(...), 'b' => $b ?? null];
        $statuses = ($b['status'] ?? '') === 'company_credit'
            ? ['pending_payment', 'company_credit', 'cancelled']
            : ['pending_payment', 'paid', 'paid_demo', 'company_credit', 'cancelled'];
        foreach ($statuses as $status) {
            $viewData['status-rows1'][] = [
                'status' => $status ?? null,
                'b' => $b ?? null,
                'adminStatus' => $this->adminStatus(...),
            ];
        }

        $html = $this->views->make('admin.tools.admin-status-form.btn', ['bodySections' => $viewData ?? []])
            ->render();
        if (($b['status'] ?? '') === 'company_credit') {
            $invoiceId = (int) ($this->connection->table('accounting_invoices')
                ->where('booking_id', (int) $b['id'])->where('invoice_type', 'sales')->value('id') ?? 0);
            $url = $invoiceId > 0
                ? $this->siteContextService->url('/admin/accounting', ['view' => 'invoices', 'invoice_id' => $invoiceId])
                : $this->siteContextService->url('/admin/accounting', ['view' => 'invoices', 'booking_id' => (int) $b['id']]);
            $label = $invoiceId > 0 ? 'فتح فاتورة العميل ومتابعة الأقساط' : 'إصدار فاتورة مديونية العميل';
            $html .= '<a class="btn secondary booking-credit-invoice-link" href="'
                .$this->siteContextService->h($url).'">'.$this->siteContextService->h($label).'</a>';
        }

        return $html;
    }

    public function adminTabPermission(string $tab): string
    {
        return 'admin.pages.'.$tab.'.view';
    }

    public function adminTokenForm(string $action): string
    {
        return $this->views->make(
            'admin.tools.admin-token-form.input',
            [
                'siteContextService' => $this->siteContextService,
                'action' => $action ?? null,
            ]
        )->render();
    }
}
