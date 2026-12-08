<?php

namespace App\Services;

use App\Repositories\AccountingAccountRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class AdminAccountingService
{
    public function __construct(
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly AccountingAccountRepository $accounts,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function accountingAccountOptions(?string $type = null): string
    {
        $viewData = [];
        foreach ($this->accountingPostableAccounts($type) as $account) {
            $viewData['account-rows1'][] = ['account' => $account ?? null];
        }

        return $this->views->make(
            'admin.accounting.accounting-account-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingAccounts(bool $activeOnly = true): array
    {
        return $this->accounts->ordered($activeOnly);
    }

    public function accountingActor(): string
    {
        if (! empty($this->session->get('portal.admin_staff_id'))) {

            $q = $this->connection->table('admin_staff')
                ->select('email')
                ->where('id', $this->session->get('portal.admin_staff_id'))
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            return (string) ((array_values($q->first(null, []))[0] ?? false) ?: 'مدير الإدارة');
        }

        return 'المدير الرئيسي';
    }

    public function accountingCashAccountOptions(): string
    {
        $viewData = [];
        $viewData['option'] = true;
        foreach ($this->accountingPostableAccounts('asset') as $account) {
            if (str_starts_with((string) $account['code'], '11')) {
                $account['suggested_payment_method'] = AccountingVoucherRegistry::accountPaymentMethod($account);
                $viewData['account-rows1'][] = ['account' => $account ?? null];
            }
        }

        return $this->views->make(
            'admin.accounting.accounting-cash-account-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingChartRollup(
        int $parentId,
        array $tree,
        array &$totals,
        array $directBalances,
    ): float
    {
        $sum = 0.0;
        foreach ($tree[$parentId] ?? [] as $row) {
            $id = (int) $row['id'];
            $nodeTotal = (float) ($directBalances[$id] ?? 0.0)
                + $this->accountingChartRollup($id, $tree, $totals, $directBalances);
            $totals[$id] = $nodeTotal;
            $sum += $nodeTotal;
        }

        return $sum;
    }

    public function accountingChartRows(int $parentId, array $tree, array $totals): string
    {
        $viewData = [];
        foreach ($tree[$parentId] ?? [] as $row) {
            $rowViewIndex1 = ($rowViewIndex1 ?? -1) + 1;
            $id = (int) $row['id'];
            $level = (int) $row['level'];
            $group = (bool) $row['is_group'];
            $viewData['row-rows1'][$rowViewIndex1]['accounting-level-row'] = [
                'level' => $level ?? null,
                'row' => $row ?? null,
                'adminToolsService' => $this->adminToolsService,
                'group' => $group ?? null,
                'accountingTypeLabel' => $this->accountingTypeLabel(...),
                'travelBookingService' => $this->travelBookingService,
                'totals' => $totals ?? null,
                'id' => $id ?? null,
            ];
            $viewData['row-rows1'][$rowViewIndex1]['accounting-chart-rows'] = ['value' => $this
                ->accountingChartRows($id, $tree, $totals)];
        }

        return $this->views->make(
            'admin.accounting.accounting-chart-rows.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingPostableAccounts(?string $type = null): array
    {
        return $this->accounts->postable($type);
    }

    public function accountingRenderChart(ConnectionInterface $connection): array
    {
        $panels = [];
        $rows = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->leftJoin('accounting_lines as l', 'l.account_id', '=', 'a.id')
            ->selectRaw(('a.id,a.code,a.name_ar,a.name_en,a.account_type,a.active,h.parent_id,'
                            .'h.level,h.is_group,COALESCE(SUM(CASE WHEN a.account_type IN '
                            .'(\'liability\',\'equity\',\'revenue\') THEN l.credit-l.debit '
                            .'ELSE l.debit-l.credit END),0) direct_balance'))
            ->groupByRaw('a.id,h.parent_id,h.level,h.is_group')
            ->orderByRaw('a.code')
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
        $byId = [];
        $children = [];
        $totals = [];
        $levelCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $byId[$id] = $row;
            $parent = $row['parent_id'] === null ? 0 : (int) $row['parent_id'];
            $children[$parent][] = $row;
            $levelCounts[(int) $row['level']]++;
            $totals[$id] = (float) $row['direct_balance'];
        }
        $directBalances = $totals;
        $this->accountingChartRollup(0, $children, $totals, $directBalances);
        $level = (int) ($this->request->query('chart_level') ?? 1);
        if ($level < 1 || $level > 4) {
            $level = 1;
        }
        $parentId = 0;
        $parentOptions = [];
        if ($level > 1) {
            foreach ($rows as $row) {
                if ((int) $row['level'] === $level - 1) {
                    $parentOptions[] = $row;
                }
            }
            $requested = (int) ($this->request->query('chart_parent') ?? 0);
            $parentId = isset($byId[$requested])
                && (int) $byId[$requested]['level'] === $level - 1 ? $requested : (int) ($parentOptions[0]['id']
                    ?? 0);
        }
        $visible = $children[$parentId] ?? [];
        $makeUrl = fn (int $n, int $pid = 0): string => $this->siteContextService->h(
            $this->siteContextService->url(
                '/admin/accounting', [ 'view' => 'accounts', 'chart_level' => $n] + ($pid ? ['chart_parent' => $pid] : [])
            )
        );
        $responseData = [];
        $responseData['box'] = ['rows' => $rows ?? null];
        for ($i = 1; $i <= 4; $i++) {
            $responseData['item-rows1'][] = [
                'level' => $level ?? null,
                'i' => $i ?? null,
                'makeUrl' => $makeUrl ?? null,
                'levelCounts' => $levelCounts ?? null,
            ];
        }
        $responseData['content'] = true;
        if ($level > 1) {
            $responseData['accounting-chart-parent-filter'] = ['level' => $level ?? null];
            foreach ($parentOptions as $option) {
                $responseData['option-rows2'][] = ['option' => $option ?? null, 'parentId' => $parentId ??
                    null];
            }
            $responseData['btn'] = true;
        }
        $chosenParent = $level === 1 ? null : $byId[$parentId] ?? null;
        $responseData['accounting-chart-context'] = [
            'siteContextService' => $this->siteContextService,
            'chosenParent' => $chosenParent ?? null,
            'level' => $level ?? null,
            'visible' => $visible ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-chart.panel',
            ['sections' => $responseData ?? []],
        );
        foreach ($visible as $row) {
            $id = (int) $row['id'];
            $parent = $row['parent_id'] === null ? null : $byId[(int) $row['parent_id']] ?? null;
            $parentHref = $parent ? $makeUrl($level - 1, (int) ($parent['parent_id'] ?? 0))
                .'#chart-account-'
                .(int) $parent['id'] : '';
            $panels[] = $this->views->make(
                'admin.accounting.accounting-render-chart.chart-account',
                [
                    'id' => $id ?? null,
                    'row' => $row ?? null,
                    'siteContextService' => $this->siteContextService,
                    'parent' => $parent ?? null,
                    'parentHref' => $parentHref ?? null,
                    'accountingTypeLabel' => $this->accountingTypeLabel(...),
                    'travelBookingService' => $this->travelBookingService,
                    'totals' => $totals ?? null,
                    'makeUrl' => $makeUrl,
                    'level' => $level,
                ]
            );
        }
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-chart.accounting-chart-empty',
            [
                'visible' => $visible ?? null,
                'level' => $level ?? null,
                'parentOptions' => $parentOptions ?? null,
            ]
        );
        if ($level > 1 && ! $parentOptions) {
            $panels[] = $this->views->make(
                'admin.accounting.accounting-render-chart.box-2',
                ['level' => $level ?? null]
            );

            return $panels;
        }
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-chart.box-3',
            [
                'level' => $level ?? null,
                'chosenParent' => $chosenParent ?? null,
                'siteContextService' => $this->siteContextService,
                'parentId' => $parentId ?? null,
                'accountingTypeOptions' => $this->accountingTypeOptions(...),
            ]
        );

        return $panels;
    }

    public function accountingRenderLedger(ConnectionInterface $connection, string $from, string $to): array
    {
        $panels = [];
        $accountId = $this->siteContextService->queryId('accounting_accounts', 'account_id');
        $responseData = [];
        $responseData['box'] = ['from' => $from ?? null, 'to' => $to ?? null];
        foreach ($this->accountingAccounts(false) as $account) {
            $responseData['account-rows1'][] = ['account' => $account ?? null, 'accountId' => $accountId ??
                null];
        }
        $responseData['btn'] = true;
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-ledger.panel',
            ['sections' => $responseData ?? []],
        );
        if ($accountId < 1) {
            $panels[] = $this->views->make('admin.accounting.accounting-render-ledger.accounting-empty-hint');

            return $panels;
        }

        $q = $connection->table('accounting_accounts')
            ->where('id', $accountId)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $account = $q->first(null, false);
        if (! $account) {
            $panels[] = $this->views->make('admin.accounting.accounting-render-ledger.accounting-empty-hint-2');

            return $panels;
        }
        $normalCredit = in_array($account['account_type'], ['liability', 'equity', 'revenue'], true);
        $balanceSql = $normalCredit ? 'credit-debit' : 'debit-credit';
        $opening = (float) $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id',
                '=', 'l.entry_id')
            ->where('l.account_id', $accountId)
            ->where('e.entry_date', '<', $from)
            ->selectRaw('COALESCE(SUM('.$balanceSql.'),0) AS opening')
            ->first()->opening;
        $running = $opening;
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-ledger.accounting-ledger-title',
            [
                'account' => $account ?? null,
                'travelBookingService' => $this->travelBookingService,
                'opening' => $opening ?? null,
                'from' => $from ?? null,
                'running' => $running ?? null,
            ]
        );

        $q = $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
            ->select('e.id', 'e.entry_date', 'e.description', 'e.source_type', 'l.debit', 'l.credit',
                'l.line_description')
            ->whereRaw('l.account_id=? AND e.entry_date BETWEEN ? AND ?', [$accountId, $from, $to])
            ->orderByRaw('e.entry_date,e.id,l.id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $responseData = [];
        foreach ($q as $line) {
            $running += $normalCredit ? (float) $line['credit'] - (float) $line['debit'] : (float) $line['debit'] - (float) $line['credit'];
            $responseData['line-rows1'][] = [
                'line' => $line ?? null,
                'siteContextService' => $this->siteContextService,
                'accountingSourceLabel' => $this->accountingSourceLabel(...),
                'travelBookingService' => $this->travelBookingService,
                'running' => $running ?? null,
            ];
        }
        $responseData['accounting-closing'] = [
            'travelBookingService' => $this->travelBookingService,
            'running' => $running ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-ledger.panel-5',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function accountingRenderStatements(ConnectionInterface $connection, string $from, string $to): array
    {
        $panels = [];
        $statement = (string) ($this->request->query('statement') ?? 'income');
        if (! in_array($statement, ['income', 'position', 'cashflow'], true)) {
            $statement = 'income';
        }
        $isEnglish = $this->siteContextService->currentLanguage() === 'en';
        $statementLabels = $isEnglish
            ? ['income' => 'Income statement', 'position' => 'Balance sheet', 'cashflow' => 'Cash flow statement']
            : ['income' => 'قائمة الدخل', 'position' => 'قائمة المركز المالي', 'cashflow' => 'قائمة التدفقات النقدية'];
        $responseData = [];
        $responseData['accounting-statement-tabs'] = true;
        $responseData['siteContextService'] = $this->siteContextService;
        foreach ($statementLabels as $key => $label) {
            $responseData['label-rows1'][] = [
                'statement' => $statement ?? null,
                'key' => $key ?? null,
                'siteContextService' => $this->siteContextService,
                'from' => $from ?? null,
                'to' => $to ?? null,
                'label' => $label ?? null,
            ];
        }
        $statementLabel = $statementLabels[$statement];
        $responseData['accounting-statement-heading'] = [
            'statementLabel' => $statementLabel ?? null,
            'siteContextService' => $this->siteContextService,
            'statement' => $statement ?? null,
            'to' => $to ?? null,
            'from' => $from ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-statements.panel',
            ['sections' => $responseData ?? []],
        );
        if ($statement === 'income') {
            $q = $connection->table('accounting_entries as e')
                ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                ->selectRaw('a.id,a.code,a.name_ar,a.name_en,a.account_type,'
                    .'SUM(CASE WHEN a.account_type=\'revenue\' THEN l.credit-l.debit '
                    .'ELSE l.debit-l.credit END) amount')
                ->whereRaw(('e.entry_date BETWEEN ? AND ? AND a.account_type IN '
                                    .'(\'revenue\',\'expense\')'),
                    [$from, $to])
                ->groupBy('a.id', 'a.code', 'a.name_ar', 'a.name_en', 'a.account_type')
                ->orderBy('a.account_type')
                ->orderBy('a.code')
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            $incomeStatement = [
                'operating_revenue' => [], 'other_income' => [], 'cost_of_sales' => [],
                'operating_expenses' => [], 'other_expenses' => [], 'income_tax' => [],
            ];
            $totals = array_fill_keys(array_keys($incomeStatement), 0.0);
            $containsAny = static function (string $value, array $terms): bool {
                foreach ($terms as $term) {
                    if ($term !== '' && mb_stripos($value, $term) !== false) {
                        return true;
                    }
                }

                return false;
            };
            foreach ($q as $row) {
                $code = (string) ($row['code'] ?? '');
                $name = trim((string) ($row['name_ar'] ?? '').' '.(string) ($row['name_en'] ?? ''));
                $amount = (float) ($row['amount'] ?? 0);

                if ($row['account_type'] === 'revenue') {
                    $category = (str_starts_with($code, '48') || str_starts_with($code, '49')
                        || $containsAny($name, ['إيرادات أخرى', 'دخل آخر', 'other income', 'non-operating income']))
                        ? 'other_income'
                        : 'operating_revenue';
                } elseif ($containsAny($name, [
                    'ضريبة دخل', 'ضريبة الدخل', 'زكاة', 'income tax', 'corporate tax', 'zakat',
                ])) {
                    $category = 'income_tax';
                } elseif (str_starts_with($code, '51') || str_starts_with($code, '52')
                    || $containsAny($name, [
                        'تكلفة الخدمات', 'تكلفة المبيعات', 'تكلفة الإيرادات', 'تكلفة مباشرة',
                        'cost of sales', 'cost of services', 'direct cost',
                    ])) {
                    $category = 'cost_of_sales';
                } elseif (str_starts_with($code, '58') || str_starts_with($code, '59')
                    || $containsAny($name, [
                        'مصروفات أخرى', 'مصروف آخر', 'خسائر أخرى', 'other expense',
                        'other loss', 'non-operating expense',
                    ])) {
                    $category = 'other_expenses';
                } else {
                    $category = 'operating_expenses';
                }

                $row['amount'] = $amount;
                $incomeStatement[$category][] = $row;
                $totals[$category] += $amount;
            }

            $grossProfit = $totals['operating_revenue'] - $totals['cost_of_sales'];
            $operatingProfit = $grossProfit - $totals['operating_expenses'];
            $profitBeforeTax = $operatingProfit + $totals['other_income'] - $totals['other_expenses'];
            $netProfit = $profitBeforeTax - $totals['income_tax'];
            $panels[] = $this->views->make(
                'admin.accounting.accounting-render-statements.income-statement',
                [
                    'travelBookingService' => $this->travelBookingService,
                    'siteContextService' => $this->siteContextService,
                    'incomeStatement' => $incomeStatement,
                    'totals' => $totals,
                    'grossProfit' => $grossProfit,
                    'operatingProfit' => $operatingProfit,
                    'profitBeforeTax' => $profitBeforeTax,
                    'netProfit' => $netProfit,
                ],
            );

            return $panels;
        }
        if ($statement === 'position') {

            $q = $connection->query()
                ->fromRaw(('accounting_accounts a LEFT JOIN accounting_lines l ON '
                    .'l.account_id=a.id ')
.'LEFT JOIN accounting_entries e ON e.id=l.entry_id AND e.entry_date<=?', [$to])
                ->selectRaw('a.id,a.code,a.name_ar,a.name_en,a.account_type,COALESCE(SUM(CASE WHEN e.id IS '
                .'NULL THEN 0 WHEN a.account_type IN (\'liability\',\'equity\') THEN '
                .'l.credit-l.debit ELSE l.debit-l.credit END),0) amount')
                ->whereRaw('a.account_type IN (\'asset\',\'liability\',\'equity\')')
                ->groupByRaw('a.id')
                ->orderByRaw('a.account_type,a.code')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $rows = $q->all();
            $assets = 0.0;
            $liabilities = 0.0;
            $equity = 0.0;
            foreach ($rows as $row) {
                if ($row['account_type'] === 'asset') {
                    $assets += (float) $row['amount'];
                } elseif ($row['account_type'] === 'liability') {
                    $liabilities += (float) $row['amount'];
                } else {
                    $equity += (float) $row['amount'];
                }
            }

            $q = $connection->table('accounting_entries as e')
                ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                ->selectRaw(('COALESCE(SUM(CASE WHEN a.account_type=\'revenue\' THEN '
                                    .'l.credit-l.debit ')
                .'ELSE -(l.debit-l.credit) END),0)')
                ->where('e.entry_date', '<=', $to)
                ->whereRaw('a.account_type IN (\'revenue\',\'expense\')')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $retained = (float) (array_values($q->first(null, []))[0] ?? false);
            $responseData = [];
            $responseData['accounting-position-grid'] = true;
            foreach ($rows as $row) {
                $rowViewIndex1 = ($rowViewIndex1 ?? -1) + 1;
                $responseData['row-rows1'][$rowViewIndex1]['div-2'] = [
                    'row' => $row ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['statement-total-3'] = [
                'travelBookingService' => $this->travelBookingService,
                'assets' => $assets ?? null,
            ];
            foreach ($rows as $row) {
                $rowViewIndex2 = ($rowViewIndex2 ?? -1) + 1;
                $responseData['row-rows2'][$rowViewIndex2]['div-3'] = [
                    'row' => $row ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['statement-section-label'] = true;
            foreach ($rows as $row) {
                $responseData['row-rows3'][] = [
                    'row' => $row ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['statement-total-4'] = [
                'travelBookingService' => $this->travelBookingService,
                'retained' => $retained ?? null,
                'liabilities' => $liabilities ?? null,
                'equity' => $equity ?? null,
                'assets' => $assets ?? null,
            ];
            $panels[] = $this->views->make(
                'admin.accounting.accounting-render-statements.panel-3',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }

        // Direct-method cash flow: count the cash/bank lines in each journal
        // entry once, then classify the movement by its source and counterpart.
        // Vouchers are not queried independently, so a voucher linked to an
        // entry cannot duplicate that entry's cash movement.
        $q = $connection->table('accounting_entries as e')
            ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->selectRaw(
                'e.id,e.source_type,e.source_id,'
                .'SUM(CASE WHEN a.code LIKE \'11%\' THEN l.debit-l.credit ELSE 0 END) cash_net,'
                .'SUM(CASE WHEN a.code NOT LIKE \'11%\' AND a.code LIKE \'15%\' '
                .'THEN ABS(l.debit-l.credit) ELSE 0 END) fixed_asset_activity,'
                .'SUM(CASE WHEN a.code NOT LIKE \'11%\' AND a.account_type=\'equity\' '
                .'THEN ABS(l.debit-l.credit) ELSE 0 END) equity_activity,'
                .'SUM(CASE WHEN a.code NOT LIKE \'11%\' AND a.account_type=\'liability\' AND '
                .'(a.name_ar LIKE \'%قرض%\' OR a.name_ar LIKE \'%تمويل%\' OR '
                .'a.name_ar LIKE \'%تسهيلات ائتمانية%\' OR LOWER(COALESCE(a.name_en,\'\')) LIKE \'%loan%\' '
                .'OR LOWER(COALESCE(a.name_en,\'\')) LIKE \'%borrow%\' OR '
                .'LOWER(COALESCE(a.name_en,\'\')) LIKE \'%financ%\' OR '
                .'LOWER(COALESCE(a.name_en,\'\')) LIKE \'%credit facility%\') '
                .'THEN ABS(l.debit-l.credit) ELSE 0 END) financing_debt_activity'
            )
            ->whereBetween('e.entry_date', [$from, $to])
            ->groupBy('e.id', 'e.source_type', 'e.source_id')
            ->havingRaw('ABS(cash_net) > 0.00001')
            ->orderBy('e.entry_date')
            ->orderBy('e.id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        $activities = [
            'operating' => ['inflows' => 0.0, 'outflows' => 0.0, 'net' => 0.0],
            'investing' => ['inflows' => 0.0, 'outflows' => 0.0, 'net' => 0.0],
            'financing' => ['inflows' => 0.0, 'outflows' => 0.0, 'net' => 0.0],
        ];
        foreach ($q as $row) {
            $cashNet = (float) ($row['cash_net'] ?? 0);
            $sourceType = (string) ($row['source_type'] ?? '');
            $sourceId = (string) ($row['source_id'] ?? '');
            $isAssetPurchase = str_starts_with($sourceId, 'asset-buy-')
                || $sourceType === 'asset_purchase_invoice'
                || (float) ($row['fixed_asset_activity'] ?? 0) > 0;
            $isFinancing = in_array($sourceType, [
                'financing', 'capital', 'capital_injection', 'loan', 'loan_receipt', 'loan_payment',
            ], true)
                || (float) ($row['equity_activity'] ?? 0) > 0
                || (float) ($row['financing_debt_activity'] ?? 0) > 0;

            $activity = $isAssetPurchase ? 'investing' : ($isFinancing ? 'financing' : 'operating');
            $activities[$activity]['net'] += $cashNet;
            if ($cashNet > 0) {
                $activities[$activity]['inflows'] += $cashNet;
            } else {
                $activities[$activity]['outflows'] += abs($cashNet);
            }
        }

        $q = $connection->table('accounting_entries as e')
            ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->selectRaw('COALESCE(SUM(l.debit-l.credit),0)')
            ->whereRaw('a.code LIKE \'11%\'')
            ->where('e.entry_date', '<', $from)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $opening = (float) (array_values($q->first(null, []))[0] ?? false);
        $net = $activities['operating']['net']
            + $activities['investing']['net']
            + $activities['financing']['net'];
        $closing = $opening + $net;
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-statements.accounting-statement-2',
            [
                'travelBookingService' => $this->travelBookingService,
                'siteContextService' => $this->siteContextService,
                'opening' => $opening ?? null,
                'activities' => $activities ?? [],
                'net' => $net ?? null,
                'closing' => $closing ?? null,
            ]
        );

        return $panels;
    }

    public function accountingRenderTrialBalance(ConnectionInterface $connection, string $from, string $to): array
    {
        $panels = [];
        $rows = $this->accountingTrialBalanceRows($connection, $from, $to);
        $totals = [
            'opening_debit' => 0.0,
            'opening_credit' => 0.0,
            'period_debit' => 0.0,
            'period_credit' => 0.0,
            'closing_debit' => 0.0,
            'closing_credit' => 0.0,
        ];
        $responseData = [];
        $responseData['box'] = [
            'to' => $to ?? null,
            'rows' => $rows ?? null,
            'from' => $from ?? null,
        ];
        foreach ($rows as $row) {
            $rowViewIndex1 = ($rowViewIndex1 ?? -1) + 1;
            $opening = $this->accountingTrialBalanceSide((float) $row['opening_debit'], (float) $row['opening_credit']);
            $periodDebit = (float) $row['period_debit'];
            $periodCredit = (float) $row['period_credit'];
            $closing = $this->accountingTrialBalanceSide($opening[0] + $periodDebit, $opening[1] +
                $periodCredit);
            $values = [
                'opening_debit' => $opening[0],
                'opening_credit' => $opening[1],
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing_debit' => $closing[0],
                'closing_credit' => $closing[1],
            ];
            foreach ($values as $key => $value) {
                $totals[$key] += $value;
            }
            $responseData['row-rows1'][$rowViewIndex1]['tr'] = [
                'row' => $row ?? null,
                'accountingTypeLabel' => $this->accountingTypeLabel(...),
            ];
            foreach ($values as $value) {
                $responseData['row-rows1'][$rowViewIndex1]['value-rows2'][] = [
                    'travelBookingService' => $this->travelBookingService,
                    'value' => $value ?? null,
                ];
            }
            $responseData['row-rows1'][$rowViewIndex1]['content'] = true;
        }
        $responseData['accounting-closing'] = true;
        foreach ($totals as $value) {
            $responseData['value-rows3'][] = [
                'travelBookingService' => $this->travelBookingService,
                'value' => $value ?? null,
            ];
        }
        $responseData['accounting-trial-status'] = true;
        foreach ([
            'قبل الفترة' => ['opening_debit', 'opening_credit'],
            'حركة الفترة' => ['period_debit', 'period_credit'],
            'بعد الفترة' => ['closing_debit', 'closing_credit'],
        ] as $label => $keys) {
            $diff = abs($totals[$keys[0]] - $totals[$keys[1]]);
            $responseData['keys-rows4'][] = [
                'travelBookingService' => $this->travelBookingService,
                'diff' => $diff ?? null,
                'label' => $label ?? null,
            ];
        }
        $responseData['content-2'] = true;
        $panels[] = $this->views->make(
            'admin.accounting.accounting-render-trial-balance.panel',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function accountingSourceLabel(string $source): string
    {
        return [
            'booking' => 'تحصيل حجز',
            'receipt' => 'سند قبض',
            'payment' => 'سند صرف',
            'expense' => 'سند مصروف',
            'manual' => 'قيد يومية',
            'invoice_sale' => 'فاتورة مبيعات',
            'invoice_purchase' => 'فاتورة مشتريات',
            'asset_purchase_invoice' => 'فاتورة شراء أصل',
            'settlement' => 'تسوية فاتورة',
            'reversal' => 'قيد عكسي',
            'invoice_credit' => 'إشعار دائن',
            'invoice_debit' => 'إشعار مدين',
            'fx_revaluation' => 'إعادة تقييم عملة',
            'asset_depreciation' => 'إهلاك أصل',
            'payroll' => 'استحقاق رواتب',
        ][$source] ?? 'حركة';
    }

    public function accountingTrialBalanceRows(ConnectionInterface $connection, string $from, string $to): array
    {

        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->leftJoin('accounting_lines as l', 'l.account_id', '=', 'a.id')
            ->leftJoin('accounting_entries as e', 'e.id', '=', 'l.entry_id')
            ->selectRaw('a.id,a.code,a.name_ar,a.name_en,a.account_type,COALESCE(SUM(CASE WHEN '
            .'e.entry_date<? THEN l.debit ELSE 0 END),0) '
            .('opening_debit,COALESCE(SUM(CASE WHEN e.entry_date<? THEN '
                .'l.credit ELSE ')
            .('0 END),0) opening_credit,COALESCE(SUM(CASE WHEN e.entry_date '
                .'BETWEEN ? ')
            .('AND ? THEN l.debit ELSE 0 END),0) period_debit,'
                .'COALESCE(SUM(CASE WHEN ')
            .('e.entry_date BETWEEN ? AND ? THEN l.credit ELSE 0 END),0) '
                .'period_credit'), [$from, $from, $from, $to, $from,
                    $to])
            ->where('h.is_group', 0)
            ->groupByRaw('a.id')
            ->orderByRaw('a.code')
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return $q->all();
    }

    public function accountingTrialBalanceSide(float $debit, float $credit): array
    {
        $net = $debit - $credit;

        return [max(0, $net), max(0, -$net)];
    }

    public function accountingTypeLabel(string $type): string
    {
        return [
            'asset' => 'أصول',
            'liability' => 'التزامات',
            'equity' => 'حقوق ملكية',
            'revenue' => 'إيرادات',
            'expense' => 'مصروفات',
        ][$type] ?? $type;
    }

    public function accountingTypeOptions(): string
    {
        $english = $this->request->query('lang', $this->siteContextService->currentLanguage()) === 'en';
        $labels = $english ? [
            'asset' => 'Assets',
            'liability' => 'Liabilities',
            'equity' => 'Equity',
            'revenue' => 'Revenue',
            'expense' => 'Expenses',
        ] : [
            'asset' => 'أصول',
            'liability' => 'التزامات',
            'equity' => 'حقوق ملكية',
            'revenue' => 'إيرادات',
            'expense' => 'مصروفات',
        ];
        $viewData = [];
        foreach ($labels as $key => $label) {
            $viewData['label-rows1'][] = ['key' => $key ?? null, 'label' => $label ?? null];
        }

        return $this->views->make(
            'admin.accounting.accounting-type-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }
}
