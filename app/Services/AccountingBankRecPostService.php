<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

#[Scoped]
final class AccountingBankRecPostService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingControlsService $adminAccountingControlsService,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly AdminBankReconciliationService $adminBankReconciliationService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
    ) {}

    public function create(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
            $this->createReconciliation($connection, $recId)
        );
    }

    private function createReconciliation(ConnectionInterface $connection, int $recId): void
    {
        $account = (int) ($this->request->post('account_id') ?? 0);
        $start = (string) ($this->request->post('period_start') ?? '');
        $end = (string) ($this->request->post('period_end') ?? '');
        $opening = filter_var(
            $this->request->post('opening_balance') ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $closing = filter_var(
            $this->request->post('closing_balance') ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $note = trim((string) ($this->request->post('notes') ?? ''));
        if (! $this->siteContextService->validDate($start)
            || ! $this->siteContextService->validDate($end)
            || $start > $end
            || $opening === false
            || $closing === false
            || abs($opening) > 999999999
            || abs($closing) > 999999999
            || mb_strlen($note) > 250) {
            throw new \DomainException('راجع حساب البنك والفترة ورصيدي البداية والنهاية.');
        }

        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->selectRaw('1')
            ->where('a.id', $account)
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->where('a.account_type', 'asset')
            ->whereRaw('a.code LIKE \'11%\'')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if (! (array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('اختر حساب بنك أو صندوق تفصيليًا ونشطًا.');
        }
        $connection->beginTransaction();

        $lock = $connection->table('accounting_accounts')
            ->select('id')
            ->where('id', $account)
            ->lockForUpdate()
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        $q = $connection->table('accounting_bank_reconciliations')
            ->select('id')
            ->whereRaw('account_id=? AND NOT(period_end<? OR period_start>?)', [$account, $start, $end])
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('يوجد كشف تسوية آخر متداخل على الحساب والفترة المحددين.');
        }

        $future = $connection->table('accounting_bank_reconciliations')
            ->select('id')
            ->where('account_id', $account)
            ->where('period_start', '>', $start)
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($future->first(null, []))[0] ?? false)) {
            throw new \DomainException('أنشئ التسويات حسب الترتيب الزمني؛ توجد تسوية لفترة لاحقة بالفعل.');
        }

        $prev = $connection->table('accounting_bank_reconciliations')
            ->select('id', 'period_end', 'closing_balance', 'reconciliation_status')
            ->where('account_id', $account)
            ->where('period_end', '<', $start)
            ->orderByRaw('period_end DESC')
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $previous = $prev->first(null, false);
        if ($previous && $previous['reconciliation_status'] !== 'completed') {
            throw new \DomainException('أكمل آخر تسوية لهذا الحساب قبل بدء فترة جديدة.');
        }
        if ($previous
            && $previous['period_end'] === date('Y-m-d', strtotime($start.' -1 day'))
            && abs((float) $previous['closing_balance'] - (float) $opening) > 0.01) {
            throw new \DomainException('رصيد بداية الكشف لا يساوي رصيد نهاية التسوية السابقة مباشرة.');
        }

        $id = (int) $connection->table('accounting_bank_reconciliations')
            ->insertGetId([
                'account_id' => $account,
                'period_start' => $start,
                'period_end' => $end,
                'opening_balance' => number_format((float) $opening, 2, '.', ''),
                'closing_balance' => number_format((float) $closing, 2, '.', ''),
                'reconciliation_status' => 'draft',
                'notes' => $note ?: null,
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $id,
            'إنشاء جلسة تسوية بنكية'
        );
        $connection->commit();
        $this->siteContextService->flash('تم إنشاء جلسة التسوية. أضف سطور كشف البنك ثم طابقها.');
        $this->travelBookingService->redirect('/admin/accounting?view=bank&reconciliation_id='.
            $id);
        
    }
    public function update(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->updateReconciliation($connection, $recId)
        );
    }

    private function updateReconciliation(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('لا يمكن تعديل تسوية مكتملة؛ أعد فتحها أولًا.');
        }
        $opening = filter_var(
            $this->request->post('opening_balance') ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $closing = filter_var(
            $this->request->post('closing_balance') ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $note = trim((string) ($this->request->post('notes') ?? ''));
        if ($opening === false || $closing === false || abs($opening) > 999999999
            || abs($closing) > 999999999
            || mb_strlen($note) > 250) {
            throw new \DomainException('أدخل أرصدة كشف صحيحة وملاحظة لا تتجاوز 250 حرفًا.');
        }
        $connection->table('accounting_bank_reconciliations')
            ->where('id', $recId)
            ->update([
                'opening_balance' => number_format((float) $opening, 2, '.', ''),
                'closing_balance' => number_format((float) $closing, 2, '.', ''),
                'notes' => $note ?: null,
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'تعديل أرصدة كشف التسوية'
        );
        $connection->commit();
        $this->siteContextService->flash('تم حفظ أرصدة كشف البنك.');
        
    }
    public function saveLine(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->saveBankLine($connection, $recId)
        );
    }

    private function saveBankLine(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('التسوية مكتملة ولا تقبل حركات جديدة.');
        }
        $date = (string) ($this->request->post('statement_date') ?? '');
        $desc = trim((string) ($this->request->post('description') ?? ''));
        $ref = trim((string) ($this->request->post('reference') ?? ''));
        $amount = filter_var($this->request->post('signed_amount') ?? null, FILTER_VALIDATE_FLOAT);
        if (! $this->siteContextService->validDate($date)
            || $date < $rec['period_start']
            || $date > $rec['period_end']
            || mb_strlen($desc) < 2
            || mb_strlen($desc) > 250
            || mb_strlen($ref) > 100
            || $amount === false
            || abs($amount) < 0.01
            || abs($amount) > 999999999) {
            throw new \DomainException('راجع التاريخ والوصف والمرجع والمبلغ؛ الإيداع موجب والسحب سالب.');
        }
        $connection->table('accounting_bank_statement_lines')
            ->insert([
                'reconciliation_id' => $recId,
                'account_id' => $rec['account_id'],
                'statement_date' => $date,
                'description' => $desc,
                'reference' => $ref ?: null,
                'signed_amount' => number_format((float) $amount, 2, '.', ''),
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'إضافة سطر كشف بنك'
        );
        $connection->commit();
        $this->siteContextService->flash('تمت إضافة حركة كشف البنك.');
        
    }
    public function import(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->importStatement($connection, $recId)
        );
    }

    private function importStatement(ConnectionInterface $connection, int $recId): void
    {
        $upload = $this->request->file('statement_csv');
        $parsed = $this->adminBankReconciliationService->accountingBankRecUploadedStatement(
            $upload instanceof UploadedFile ? $upload : null
        );
        if (! $parsed) {
            throw new \DomainException('اختر كشف CSV أو XLSX أولًا.');
        }
        $extension = strtolower(pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION));
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('اكتملت التسوية أثناء تجهيز الملف؛ لم يتم استيراد حركات.');
        }
        foreach ($parsed as $line) {
            if ($line[0] < $rec['period_start'] || $line[0] > $rec['period_end']) {
                throw new \DomainException(
                    'التاريخ '.$line[0]
                        .' خارج الفترة المحددة في التسوية.'
                );
            }
        }

        foreach ($parsed as $line) {
            $ins = $connection->table('accounting_bank_statement_lines')
                ->insert([
                    'reconciliation_id' => $recId,
                    'account_id' => $rec['account_id'],
                    'statement_date' => $line[0],
                    'description' => $line[1],
                    'reference' => $line[2],
                    'signed_amount' => $line[3],
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
        }
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'استيراد '.count($parsed).' حركة من '
                .strtoupper($extension)
        );
        $connection->commit();
        $this->siteContextService->flash(
            'تم استيراد '.count($parsed)
                .' حركة من كشف البنك.'
        );
        
    }
    public function deleteLine(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->deleteBankLine($connection, $recId)
        );
    }

    private function deleteBankLine(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('لا يمكن حذف حركة من تسوية مكتملة.');
        }
        $bankLine = (int) ($this->request->post('bank_line_id') ?? 0);

        $q = $connection->table('accounting_bank_statement_lines')
            ->select('id')
            ->where('id', $bankLine)
            ->where('reconciliation_id', $recId)
            ->lockForUpdate()
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if (! (array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('حركة الكشف غير موجودة.');
        }

        $q = $connection->table('accounting_bank_reconciliation_matches')
            ->selectRaw('1')
            ->where('bank_statement_line_id', $bankLine)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('فك المطابقة قبل حذف الحركة.');
        }
        $sourceId = 'BANKREC-'.$recId.'-'.$bankLine;

        $q = $connection->table('accounting_entries')
            ->select('id')
            ->where('source_type', 'manual')
            ->where('source_id', $sourceId)
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('أنشأت هذه الحركة قيدًا محاسبيًا؛ اعكس القيد أولًا ثم احذف الحركة.');
        }
        $connection->table('accounting_bank_statement_lines')
            ->where('id', $bankLine)
            ->delete();
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'حذف حركة كشف غير مطابقة'
        );
        $connection->commit();
        $this->siteContextService->flash('تم حذف حركة كشف البنك.');
        
    }
    public function match(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->matchBankLine($connection, $recId)
        );
    }

    private function matchBankLine(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('لا يمكن تغيير المطابقات بعد إكمال التسوية.');
        }
        $bankLine = (int) ($this->request->post('bank_line_id') ?? 0);

        $q = $connection->table('accounting_bank_statement_lines')
            ->where('id', $bankLine)
            ->where('reconciliation_id', $recId)
            ->lockForUpdate()
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $statement = $q->first(null, false);
        if (! $statement) {
            throw new \DomainException('حركة كشف البنك غير موجودة في هذه التسوية.');
        }
        $ids = $this->request->post('line_ids') ?? [];
        if (! is_array($ids) || ! $ids || count($ids) > 100) {
            throw new \DomainException('اختر سطرًا واحدًا أو أكثر من دفتر الأستاذ.');
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (in_array(0, $ids, true)) {
            throw new \DomainException('اختيار سطور دفتر الأستاذ غير صالح.');
        }
        $q = $connection->table('accounting_lines as l')
            ->join('accounting_entries as e', 'e.id', '=',
                'l.entry_id')
            ->select('l.id', 'l.account_id', 'l.debit', 'l.credit', 'e.entry_date')
            ->whereIn('l.id', $ids)
            ->where('l.account_id', (int) $rec['account_id'])
            ->where('e.entry_date', '<=', $rec['period_end'])
            ->whereNotExists(fn ($query) => $query->from('accounting_bank_reconciliation_matches as m')
                ->whereColumn('m.accounting_line_id',
                    'l.id'))
            ->lockForUpdate()
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $bookLines = $q->all();
        if (count($bookLines) !== count($ids)) {
            throw new \DomainException(
                'بعض قيود الأستاذ مستخدمة في مطابقة أخرى أو لا تخص حساب البنك والفترة.'
            );
        }
        $sum = round(
            array_sum(
                array_map(fn ($r) => (float) $r['debit'] - (float) $r['credit'], $bookLines)
            ),
            2
        );
        if (abs($sum - (float) $statement['signed_amount']) > 0.005) {
            throw new \DomainException('مجموع السطور المحددة لا يساوي مبلغ حركة كشف البنك.');
        }

        foreach ($bookLines as $book) {
            $ins = $connection->table('accounting_bank_reconciliation_matches')
                ->insert([
                    'bank_statement_line_id' => $bankLine,
                    'accounting_line_id' => $book['id'],
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
        }
        $first = count($bookLines) === 1 ? (int) $bookLines[0]['id'] : null;
        $connection->table('accounting_bank_statement_lines')
            ->where('id', $bankLine)
            ->update([
                'matched_line_id' => $first,
                'matched_by' => $this->adminAccountingService->accountingActor(),
                'matched_at' => $connection->raw('NOW()'),
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'مطابقة حركة بنك مع '.count($bookLines)
                .' سطر أستاذ'
        );
        $connection->commit();
        $this->siteContextService->flash('تمت المطابقة؛ إجمالي القيود يساوي مبلغ الحركة.');
        
    }
    public function unmatch(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->unmatchBankLine($connection, $recId)
        );
    }

    private function unmatchBankLine(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('أعد فتح التسوية قبل فك المطابقة.');
        }
        $bankLine = (int) ($this->request->post('bank_line_id') ?? 0);

        $q = $connection->table('accounting_bank_statement_lines')
            ->select('id')
            ->where('id', $bankLine)
            ->where('reconciliation_id', $recId)
            ->lockForUpdate()
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if (! (array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('حركة كشف البنك غير موجودة.');
        }
        $connection->table('accounting_bank_reconciliation_matches')
            ->where('bank_statement_line_id', $bankLine)
            ->delete();
        $connection->table('accounting_bank_statement_lines')
            ->where('id', $bankLine)
            ->update([
                'matched_line_id' => null,
                'matched_by' => null,
                'matched_at' => null,
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'فك مطابقة حركة بنك'
        );
        $connection->commit();
        $this->siteContextService->flash('تم فك المطابقة.');
        
    }
    public function adjust(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->adjustBankLine($connection, $recId)
        );
    }

    private function adjustBankLine(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('التسوية مكتملة ولا تقبل قيود تسوية.');
        }
        $bankLine = (int) ($this->request->post('bank_line_id') ?? 0);
        $offset = (int) ($this->request->post('offset_account_id') ?? 0);

        $q = $connection->table('accounting_bank_statement_lines')
            ->where('id', $bankLine)
            ->where('reconciliation_id', $recId)
            ->lockForUpdate()
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $statement = $q->first(null, false);
        if (! $statement) {
            throw new \DomainException('حركة الكشف غير موجودة.');
        }

        $q = $connection->table('accounting_bank_reconciliation_matches')
            ->selectRaw('1')
            ->where('bank_statement_line_id', $bankLine)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('الحركة مطابقة بالفعل.');
        }
        $sourceId = 'BANKREC-'.$recId.'-'.$bankLine;

        $q = $connection->table('accounting_entries')
            ->select('id')
            ->where('source_type', 'manual')
            ->where('source_id', $sourceId)
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException(
                ('يوجد قيد تسوية سابق لهذه الحركة؛ طابقه من دفتر الأستاذ بدل '
                    .'إنشاء قيد مكرر.')
            );
        }
        $date = (string) $statement['statement_date'];
        $this->adminAccountingControlsService->accountingAssertOpenDate($date);

        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->selectRaw('1')
            ->where('a.id', $offset)
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->where('a.id', '<>', $rec['account_id'])
            ->whereRaw('NOT(a.account_type=\'asset\' AND a.code LIKE \'11%\')')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if (! (array_values($q->first(null, []))[0] ?? false)) {
            throw new \DomainException('اختر حساب مقابل تفصيليًا، مثل رسوم بنكية أو إيراد فوائد.');
        }
        $amount = abs((float) $statement['signed_amount']);
        $desc = trim((string) ($this->request->post('adjustment_description') ?? ''));
        if (mb_strlen($desc) < 3 || mb_strlen($desc) > 250) {
            throw new \DomainException('اكتب بيانًا واضحًا لقيد التسوية.');
        }
        $entryDesc = 'تسوية بنك · '.$desc;
        $entry = (int) $connection->table('accounting_entries')
            ->insertGetId([
                'entry_date' => $date,
                'description' => $entryDesc,
                'source_type' => 'manual',
                'source_id' => $sourceId,
                'supplier' => null,
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);

        if ((float) $statement['signed_amount'] > 0) {
            $ins = $connection->table('accounting_lines')
                ->insert([
                    [
                        'entry_id' => $entry,
                        'account_id' => $rec['account_id'],
                        'debit' => number_format($amount, 2, '.', ''),
                        'credit' => '0.00',
                    ],
                    [
                        'entry_id' => $entry,
                        'account_id' => $offset,
                        'debit' => '0.00',
                        'credit' => number_format($amount, 2, '.', ''),
                    ],
                ]);
        } else {
            $ins = $connection->table('accounting_lines')
                ->insert([
                    [
                        'entry_id' => $entry,
                        'account_id' => $offset,
                        'debit' => number_format($amount, 2, '.', ''),
                        'credit' => '0.00',
                    ],
                    [
                        'entry_id' => $entry,
                        'account_id' => $rec['account_id'],
                        'debit' => '0.00',
                        'credit' => number_format($amount, 2, '.', ''),
                    ],
                ]);
        }
        $bankLedgerLine = (int) $connection->table('accounting_lines')
            ->where('entry_id', $entry)
            ->min('id');
        $connection->table('accounting_bank_reconciliation_matches')
            ->insert([
                'bank_statement_line_id' => $bankLine,
                'accounting_line_id' => $bankLedgerLine,
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
        $connection->table('accounting_bank_statement_lines')
            ->where('id', $bankLine)
            ->update([
                'matched_line_id' => $bankLedgerLine,
                'matched_by' => $this->adminAccountingService->accountingActor(),
                'matched_at' => $connection->raw('NOW()'),
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'إنشاء قيد تسوية ومطابقته'
        );
        $connection->commit();
        $this->siteContextService->flash('تم إنشاء قيد يومية متوازن وربطه بحركة البنك.');
        
    }
    public function complete(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->completeReconciliation($connection, $recId)
        );
    }

    private function completeReconciliation(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'draft') {
            throw new \DomainException('التسوية مكتملة بالفعل.');
        }
        $totals = $this->adminBankReconciliationService->accountingBankRecBookBalances($connection,
            $rec);
        if ($totals['statement_lines'] < 1
            || $totals['matched_lines'] !== $totals['statement_lines']) {
            throw new \DomainException('طابق كل حركات كشف البنك أو سجّل قيود التسوية قبل الإكمال.');
        }
        if (abs($totals['statement_balance_difference']) > 0.01) {
            throw new \DomainException(
                'مجموع حركات الكشف لا يطابق رصيد البداية والنهاية؛ الفرق '
                    .$this->travelBookingService->money($totals['statement_balance_difference'])
                    .' ر.س. راجع اكتمال الملف المستورد ورصيدي الكشف.'
            );
        }
        if (abs($totals['opening_difference']) > 0.01) {
            throw new \DomainException(
                'الرصيد الافتتاحي المعدل لا يطابق دفتر الأستاذ؛ الفرق '
                    .$this->travelBookingService->money($totals['opening_difference'])
                    .' ر.س. راجع التسوية السابقة أو الرصيد الافتتاحي.'
            );
        }
        if (abs($totals['difference']) > 0.01) {
            throw new \DomainException(
                'لا يمكن إكمال التسوية؛ الفرق بين رصيد الأستاذ والرصيد البنكي المعدل '
                    .$this->travelBookingService->money($totals['difference'])
                    .' ر.س. راجع الحركات غير المطابقة.'
            );
        }
        $connection->table('accounting_bank_reconciliations')
            ->where('id', $recId)
            ->update([
                'reconciliation_status' => 'completed',
                'book_opening_balance' => number_format($totals['book_opening'], 2, '.', ''),
                'book_closing_balance' => number_format($totals['book_closing'], 2, '.', ''),
                'outstanding_deposits' => number_format($totals['outstanding_deposits'], 2, '.', ''),
                'outstanding_withdrawals' => number_format($totals['outstanding_withdrawals'], 2, '.',
                    ''),
                'adjusted_bank_balance' => number_format($totals['adjusted_bank'], 2, '.', ''),
                'difference_amount' => number_format($totals['difference'], 2, '.', ''),
                'completed_by' => $this->adminAccountingService->accountingActor(),
                'completed_at' => $connection->raw('NOW()'),
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'إكمال التسوية البنكية بفارق صفر'
        );
        $connection->commit();
        $this->siteContextService->flash('تم إكمال التسوية البنكية؛ الأرصدة متطابقة.');
        
    }
    public function reopen(): never
    {
        $this->runAction(fn (ConnectionInterface $connection, int $recId) =>
        $this->reopenReconciliation($connection, $recId)
        );
    }

    private function reopenReconciliation(ConnectionInterface $connection, int $recId): void
    {
        $connection->beginTransaction();
        $rec = $this->adminBankReconciliationService->accountingBankRecGet($connection, $recId, true);
        if ($rec['reconciliation_status'] !== 'completed') {
            throw new \DomainException('التسوية ليست مكتملة.');
        }
        $connection->table('accounting_bank_reconciliations')
            ->where('id', $recId)
            ->update([
                'reconciliation_status' => 'draft',
                'completed_by' => null,
                'completed_at' => null,
            ]);
        $this->adminToolsService->adminAudit(
            'accounting_bank_reconciliation',
            (string) $recId,
            'إعادة فتح تسوية بنكية'
        );
        $connection->commit();
        $this->siteContextService->flash('أعيد فتح التسوية للتعديل؛ أعد فحص الفرق وأكملها بعد التصحيح.');
        
    }

    private function runAction(callable $operation): never
    {
        $connection = $this->connection;
        $recId = (int) ($this->request->post('reconciliation_id') ?? 0);
        $return = '/admin/accounting?view=bank'.($recId ? '&reconciliation_id='.$recId : '');

        try {
            $operation($connection, $recId);
        } catch (\DomainException $e) {
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            $this->siteContextService->flash($e->getMessage());
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            throw $e;
        }

        $this->travelBookingService->redirect($return);
    }

}
