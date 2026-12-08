<?php

namespace App\Services;

use App\Imports\BankStatementImport;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Importer;
use PhpOffice\PhpSpreadsheet\Reader\Exception;

#[Scoped]
final class AdminBankReconciliationService
{
    public function __construct(
        private readonly Importer $excel,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function accountingBankRecAccountOptions(?int $exclude = null): string
    {
        $viewData = [];
        foreach ($this->adminAccountingService->accountingPostableAccounts() as $a) {
            if ($exclude && $a['id'] == $exclude) {
                continue;
            }
            if ($a['account_type'] === 'asset'
                && str_starts_with((string) $a['code'], '11')) {
                continue;
            }
            $viewData['a-rows1'][] = ['a' => $a ?? null];
        }

        return $this->views->make(
            'admin.bank-reconciliation.accounting-bank-rec-account-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingBankRecBookBalances(ConnectionInterface $connection, array $rec): array
    {

        $q = $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN e.entry_date<? THEN l.debit-l.credit ELSE 0 '
            .'END),0) opening,COALESCE(SUM(CASE WHEN e.entry_date<=? THEN '
            .'l.debit-l.credit ELSE 0 END),0) closing', [$rec['period_start'], $rec['period_end']])
            ->where('l.account_id', $rec['account_id'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $balances = $q->first(null, false);

        $q = $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN e.entry_date<? AND (NOT EXISTS(SELECT 1 FROM '
            .'accounting_bank_reconciliation_matches m WHERE '
            .'m.accounting_line_id=l.id) OR EXISTS(SELECT 1 FROM '
            .'accounting_bank_reconciliation_matches m JOIN '
            .'accounting_bank_statement_lines s ON s.id=m.bank_statement_line_id '
            .'WHERE m.accounting_line_id=l.id AND s.reconciliation_id=?)) THEN '
            .('l.debit-l.credit ELSE 0 END),0) opening_outstanding,'
                .'COALESCE(SUM(CASE ')
            .('WHEN NOT EXISTS(SELECT 1 FROM '
                .'accounting_bank_reconciliation_matches m ')
            .('WHERE m.accounting_line_id=l.id) THEN l.debit-l.credit ELSE 0 '
                .'END),0) ')
            .'total_outstanding', [$rec['period_start'], $rec['id']])
            ->where('l.account_id', $rec['account_id'])
            ->where('e.entry_date', '<=', $rec['period_end'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $outstanding = $q->first(null, false);

        $stmt = $connection->table('accounting_bank_statement_lines as s')
            ->selectRaw('COUNT(*) total,SUM(CASE WHEN EXISTS(SELECT 1 FROM '
            .'accounting_bank_reconciliation_matches m WHERE '
            .'m.bank_statement_line_id=s.id) THEN 1 ELSE 0 END) '
            .'matched,COALESCE(SUM(s.signed_amount),0) movement')
            ->where('s.reconciliation_id', $rec['id'])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $lineCounts = $stmt->first(null, false);
        $adjustedOpening = (float) $rec['opening_balance'] + (float) $outstanding['opening_outstanding'];
        $openingDifference = (float) $balances['opening'] - $adjustedOpening;
        $adjusted = (float) $rec['closing_balance'] + (float) $outstanding['total_outstanding'];
        $difference = (float) $balances['closing'] - $adjusted;
        $statementBalanceDifference = (float) $rec['opening_balance'] + (float) $lineCounts['movement'] -
            (float) $rec['closing_balance'];

        return [
            'book_opening' => (float) $balances['opening'],
            'book_closing' => (float) $balances['closing'],
            'opening_outstanding' => (float) $outstanding['opening_outstanding'],
            'outstanding_net' => (float) $outstanding['total_outstanding'],
            'outstanding_deposits' => max(0, (float) $outstanding['total_outstanding']),
            'outstanding_withdrawals' => max(0, -(float) $outstanding['total_outstanding']),
            'adjusted_bank_opening' => $adjustedOpening,
            'opening_difference' => $openingDifference,
            'statement_movement' => (float) $lineCounts['movement'],
            'statement_balance_difference' => $statementBalanceDifference,
            'adjusted_bank' => $adjusted,
            'difference' => $difference,
            'statement_lines' => (int) $lineCounts['total'],
            'matched_lines' => (int) $lineCounts['matched'],
        ];
    }

    public function accountingBankRecGet(ConnectionInterface $connection, int $id, bool $lock = false): array
    {
        $q = $connection->table('accounting_bank_reconciliations as r')
            ->join('accounting_accounts as a',
                'a.id', '=', 'r.account_id')
            ->select('r.*', 'a.code as account_code', 'a.name_ar as account_name')
            ->where('r.id', $id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $row = $q->first(null, false);
        if (! $row) {
            throw new \DomainException('جلسة التسوية البنكية غير موجودة.');
        }

        return $row;
    }

    public function accountingBankRecHeaderMap(array $header): ?array
    {
        $normalize = function (string $value): string {
            $value = mb_strtolower(trim($value));

            return preg_replace('/[^\p{L}\p{N}]/u', '', $value) ?? $value;
        };
        $aliases = [
            'date' => [
                'date',
                'datetime',
                'postingdate',
                'transactiondate',
                'valuedate',
                'التاريخ',
                'تاريخ',
                'تاريخالعملية',
                'تاريخالحركة',
                'تاريخالقيد',
            ],
            'description' => [
                'description',
                'transactiondetails',
                'details',
                'narration',
                'narrative',
                'memo',
                'البيان',
                'الوصف',
                'تفاصيل',
                'التفاصيل',
                'الشرح',
                'وصفالعملية',
            ],
            'reference' => [
                'reference',
                'ref',
                'referenceno',
                'transactionid',
                'رقمالمرجع',
                'المرجع',
                'مرجع',
                'رقممرجعي',
                'رقمالحركة',
            ],
            'amount' => [
                'amount',
                'signedamount',
                'amountsar',
                'value',
                'المبلغ',
                'القيمة',
                'مبلغالعملية',
            ],
            'debit' => [
                'debit',
                'debitamount',
                'debitamountsar',
                'debitsar',
                'debitdr',
                'withdrawal',
                'withdrawalamount',
                'withdrawals',
                'مدين',
                'المبلغالمدين',
                'السحب',
                'المسحوبات',
                'مدفوعات',
                'الصادر',
                'صادر',
            ],
            'credit' => [
                'credit',
                'creditamount',
                'creditamountsar',
                'creditsar',
                'creditcr',
                'deposit',
                'depositamount',
                'deposits',
                'دائن',
                'المبلغالدائن',
                'الإيداع',
                'الايداع',
                'الإيداعات',
                'الايداعات',
                'مقبوضات',
                'الوارد',
                'وارد',
            ],
        ];
        $map = [];
        foreach ($header as $index => $cell) {
            $key = $normalize((string) $cell);
            foreach ($aliases as $field => $names) {
                if (in_array($key, $names, true)) {
                    $map[$field] = (int) $index;
                }
            }
        }
        if (isset($map['date'], $map['description'])
            && (isset($map['amount']) || isset($map['debit'], $map['credit']))) {
            $map['reference'] = $map['reference'] ?? null;

            return $map;
        }

        return null;
    }

    public function accountingBankRecParseAmount(string $raw): float|false
    {
        $raw = trim(str_replace(['−', '–', ' '], ['-', '-', ''], $raw));
        $negative = str_starts_with($raw, '(') && str_ends_with($raw, ')');
        $normalized = preg_replace('/[^0-9.\-]/u', '', $raw) ?? '';
        $amount = filter_var($normalized, FILTER_VALIDATE_FLOAT);
        if ($amount === false) {
            return false;
        }

        return $negative ? -abs((float) $amount) : (float) $amount;
    }

    public function accountingBankRecParseStatementFile(string $path, string $extension): array
    {
        $rows = [];
        if ($extension === 'csv') {
            $handle = fopen($path, 'rb');
            if (! $handle) {
                throw new \DomainException('تعذر فتح ملف CSV.');
            }
            $first = fgets($handle);
            if ($first === false) {
                fclose($handle);

                return [];
            }
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            rewind($handle);
            $index = 0;
            while (($row = fgetcsv($handle, 10000, $delimiter)) !== false) {
                if (count($row) === 1 && trim((string) $row[0]) === '') {
                    continue;
                }
                if ($index === 0 && isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
                }
                $rows[] = $row;
                $index++;
                if (count($rows) > 5001) {
                    fclose($handle);
                    throw new \DomainException('الحد الأقصى للاستيراد 5000 حركة.');
                }
            }
            fclose($handle);
        } else {
            $statement = new BankStatementImport;
            try {
                $this->excel->import($statement, $path, null, Excel::XLSX);
            } catch (Exception $exception) {
                throw new \DomainException('ملف XLSX غير صالح أو تالف.', 0, $exception);
            }
            $rows = $statement->rows;
        }
        if (! $rows) {
            return [];
        }
        $headerMap = null;
        $headerIndex = null;
        foreach (array_slice($rows, 0, 10, true) as $candidateIndex => $candidate) {
            $candidateMap = $this->accountingBankRecHeaderMap($candidate);
            if ($candidateMap) {
                $headerMap = $candidateMap;
                $headerIndex = $candidateIndex;
                break;
            }
        }
        if ($headerMap !== null) {
            array_splice($rows, 0, $headerIndex + 1);
        } else {
            $headerMap = ['date' => 0, 'description' => 1, 'reference' => 2, 'amount' => 3];
        }
        $parsed = [];
        foreach ($rows as $index => $row) {
            $get = fn ($field) => isset($headerMap[$field]) && $headerMap[$field] !== null ? $row[$headerMap[$field]] ?? '' : '';
            $date = trim((string) $get('date'));
            if (is_numeric($date) && (float) $date > 20000 && (float) $date < 80000) {
                $date = gmdate('Y-m-d', (int) round(((float) $date - 25569) * 86400));
            }
            $description = trim((string) $get('description'));
            $reference = trim((string) $get('reference'));
            $amountField = $headerMap['amount'] ?? null;
            if ($amountField !== null) {
                $amount = $this->accountingBankRecParseAmount((string) ($row[$amountField] ?? ''));
            } else {
                $debit = $this->accountingBankRecParseAmount((string) ($row[$headerMap['debit']] ?? '0'));
                $credit = $this->accountingBankRecParseAmount((string) ($row[$headerMap['credit']] ?? '0'));
                $amount = $credit === false || $debit === false ? false : (float) $credit - (float) $debit;
            }
            if ($date === '' && $description === '' && $reference === '') {
                continue;
            }
            if (! $this->siteContextService->validDate($date)
                || mb_strlen($description) < 2
                || mb_strlen($description) > 250
                || mb_strlen($reference) > 100
                || $amount === false
                || abs((float) $amount) < 0.01
                || abs((float) $amount) > 999999999) {
                throw new \DomainException(
                    'راجع صف كشف البنك رقم '.($index + 1)
                        .'؛ مطلوب تاريخ YYYY-MM-DD ووصف ومبلغ صالح.'
                );
            }
            $parsed[] = [
                $date,
                $description,
                $reference ?: null,
                number_format((float) $amount, 2, '.', ''),
            ];
            if (count($parsed) > 5000) {
                throw new \DomainException('الحد الأقصى للاستيراد 5000 حركة.');
            }
        }

        return $parsed;
    }

    public function accountingBankRecSchemaReady(ConnectionInterface $connection): bool
    {

        $q = $connection->query()
            ->fromRaw('information_schema.tables')
            ->selectRaw('COUNT(*)')
            ->whereRaw('table_schema=DATABASE()')
            ->whereRaw(('table_name IN (\'accounting_bank_reconciliations\','
                            .'\'accounting_bank_reconciliation_matches\')'))
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((int) (array_values($q->first(null, []))[0] ?? false) !== 2) {
            return false;
        }

        $q = $connection->query()
            ->fromRaw('information_schema.columns')
            ->selectRaw('COUNT(*)')
            ->whereRaw('table_schema=DATABASE()')
            ->where('table_name', 'accounting_bank_statement_lines')
            ->where('column_name', 'reconciliation_id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return (int) (array_values($q->first(null, []))[0] ?? false) === 1;
    }

    public function accountingBankRecUploadedStatement(?UploadedFile $upload): array
    {
        if (! $upload || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        if ($upload->getError() !== UPLOAD_ERR_OK
            || $upload->getSize() > 10 * 1024 * 1024) {
            throw new \DomainException('اختر كشفًا بصيغة CSV أو XLSX لا يتجاوز 10 ميجابايت.');
        }
        $extension = strtolower(pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION));
        if (! in_array($extension, ['csv', 'xlsx'], true)) {
            throw new \DomainException('الصيغ المدعومة هي CSV وExcel XLSX.');
        }
        $lines = $this->accountingBankRecParseStatementFile($upload->getPathname(), $extension);
        if (! $lines) {
            throw new \DomainException('الملف لا يحتوي على حركات قابلة للاستيراد.');
        }

        return $lines;
    }

    public function accountingBankReconciliationRender(ConnectionInterface $connection, string $from, string $to): array
    {
        $panels = [];
        if (! $this->accountingBankRecSchemaReady($connection)) {
            $panels[] = $this->views->make(
                'admin.bank-reconciliation.accounting-bank-reconciliation-render.box'
            );

            return $panels;
        }
        $selected = $this->siteContextService->queryId(
            'accounting_bank_reconciliations', 'reconciliation_id'
        );
        $accounts = [];
        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->select('a.id', 'a.code', 'a.name_ar')
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->where('a.account_type', 'asset')
            ->whereRaw('a.code LIKE \'11%\'')
            ->orderByRaw('a.code')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $accounts = $q->all();
        $responseData = [];
        $responseData['box-2'] = ['siteContextService' => $this->siteContextService];
        foreach ($accounts as $a) {
            $responseData['a-rows1'][] = ['a' => $a ?? null];
        }
        $responseData['btn'] = ['from' => $from ?? null, 'to' => $to ?? null];
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.panel-2',
            ['sections' => $responseData ?? []],
        );
        $sessions = $connection->table('accounting_bank_reconciliations as r')
            ->join('accounting_accounts as a', 'a.id', '=', 'r.account_id')
            ->selectRaw('r.*,a.code account_code,a.name_ar account_name')
            ->orderByRaw('r.period_end DESC,r.id DESC')
            ->limit(100)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $responseData = [];
        $responseData['box-3'] = true;
        foreach ($sessions as $s) {
            $diff = $s['reconciliation_status'] === 'completed' ? (float) $s['difference_amount'] : null;
            $responseData['s-rows1'][] = [
                's' => $s ?? null,
                'travelBookingService' => $this->travelBookingService,
                'diff' => $diff ?? null,
                'siteContextService' => $this->siteContextService,
            ];
        }
        $responseData['tr'] = ['sessions' => $sessions ?? null];
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.panel-3',
            ['sections' => $responseData ?? []],
        );
        $legacy = $connection->table('accounting_bank_statement_lines as s')
            ->join('accounting_accounts as a', 'a.id', '=', 's.account_id')
            ->selectRaw('s.*,a.code account_code,a.name_ar account_name')
            ->whereRaw('s.reconciliation_id IS NULL')
            ->orderByRaw('s.statement_date DESC,s.id DESC')
            ->limit(100)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $responseData = [];
        if ($legacy->count()) {
            $responseData['box-4'] = true;
            foreach ($legacy as $old) {
                $responseData['old-rows1'][] = [
                    'old' => $old ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['content'] = true;
        }
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.panel-4',
            ['sections' => $responseData ?? []],
        );
        if (! $selected) {
            return $panels;
        }
        try {
            $rec = $this->accountingBankRecGet($connection, $selected);
            $totals = $this->accountingBankRecBookBalances($connection, $rec);
        } catch (\DomainException $e) {
            $panels[] = $this->views->make(
                'admin.bank-reconciliation.accounting-bank-reconciliation-render.box-5',
                ['e' => $e ?? null]
            );

            return $panels;
        }
        $draft = $rec['reconciliation_status'] === 'draft';
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.box-6',
            [
                'draft' => $draft ?? null,
                'rec' => $rec ?? null,
                'siteContextService' => $this->siteContextService,
                'selected' => $selected ?? null,
                'totals' => $totals ?? null,
                'travelBookingService' => $this->travelBookingService,
                'adminToolsService' => $this->adminToolsService,
            ]
        );

        $stmt = $connection->table('accounting_bank_statement_lines')
            ->where('reconciliation_id', $selected)
            ->orderByRaw('statement_date,id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $bankLines = $stmt->all();

        $candidatesQ = $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
            ->selectRaw('l.id,e.entry_date,e.description,l.debit,l.credit,(l.debit-l.credit) '
            .'signed_amount')
            ->where('l.account_id', $rec['account_id'])
            ->where('e.entry_date', '<=', $rec['period_end'])
            ->whereRaw(('NOT EXISTS(SELECT 1 FROM '
                            .'accounting_bank_reconciliation_matches m WHERE ')
            .'m.accounting_line_id=l.id)')
            ->orderByRaw('e.entry_date,l.id')
            ->limit(500)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $candidates = $candidatesQ->all();
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.box-7',
            ['totals' => $totals ?? null]
        );
        foreach ($bankLines as $line) {

            $mq = $connection->table('accounting_bank_reconciliation_matches as m')
                ->join('accounting_lines as l', 'l.id', '=', 'm.accounting_line_id')
                ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
                ->selectRaw('m.accounting_line_id,e.entry_date,e.description,l.debit-l.credit '
                .'signed_amount')
                ->where('m.bank_statement_line_id', $line['id'])
                ->orderByRaw('m.accounting_line_id')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $matched = $mq->all();
            $responseData = [];
            $responseData['tr-3'] = [
                'line' => $line ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
            if ($matched) {
                $responseData['bankrec-matched-list'] = true;
                foreach ($matched as $m) {
                    $responseData['m-rows1'][] = [
                        'm' => $m ?? null,
                        'travelBookingService' => $this->travelBookingService,
                    ];
                }
                $responseData['btn-2'] = [
                    'draft' => $draft ?? null,
                    'siteContextService' => $this->siteContextService,
                    'selected' => $selected ?? null,
                    'line' => $line ?? null,
                ];
            } elseif ($draft) {
                $responseData['bankrec-delete-line'] = [
                    'siteContextService' => $this->siteContextService,
                    'selected' => $selected ?? null,
                    'line' => $line ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
                foreach ($candidates as $c) {
                    $responseData['c-rows2'][] = [
                        'c' => $c ?? null,
                        'line' => $line ?? null,
                        'travelBookingService' => $this->travelBookingService,
                    ];
                }
                $responseData['btn-3'] = [
                    'siteContextService' => $this->siteContextService,
                    'selected' => $selected ?? null,
                    'line' => $line ?? null,
                    'accountingBankRecAccountOptions' => $this->accountingBankRecAccountOptions(...),
                    'rec' => $rec ?? null,
                ];
            } else {
                $responseData['content'] = ['value' => 'غير مطابق'];
            }
            $responseData['content-2'] = true;
            $panels[] = $this->views->make(
                'admin.bank-reconciliation.accounting-bank-reconciliation-render.panel-8',
                ['sections' => $responseData ?? []],
            );
        }
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.tr-4',
            ['bankLines' => $bankLines ?? null]
        );

        $unmatchedQ = $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
            ->select('l.id', 'e.entry_date', 'e.description', 'l.debit', 'l.credit')
            ->where('l.account_id', $rec['account_id'])
            ->where('e.entry_date', '<=', $rec['period_end'])
            ->whereRaw(('NOT EXISTS(SELECT 1 FROM '
                            .'accounting_bank_reconciliation_matches m WHERE ')
            .'m.accounting_line_id=l.id)')
            ->orderByRaw('e.entry_date,l.id')
            ->limit(500)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $unmatched = $unmatchedQ->all();
        $responseData = [];
        $responseData['box-8'] = true;
        foreach ($unmatched as $u) {
            $signed = (float) $u['debit'] - (float) $u['credit'];
            $responseData['u-rows1'][] = [
                'u' => $u ?? null,
                'travelBookingService' => $this->travelBookingService,
                'signed' => $signed ?? null,
            ];
        }
        $responseData['box-9'] = ['unmatched' => $unmatched ?? null, 'rec' => $rec ?? null];
        $panels[] = $this->views->make(
            'admin.bank-reconciliation.accounting-bank-reconciliation-render.panel-10',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }
}
