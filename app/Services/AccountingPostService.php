<?php

namespace App\Services;

use App\Enums\AccountingEntryKind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class AccountingPostService
{
    public function __construct(
        private readonly CatalogTranslations $translations,
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingControlsService $adminAccountingControlsService,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly AdminAccountingCompletionService $adminAccountingCompletionService,
        private readonly AccountingInvoicePostService $accountingInvoicePostService,
        private readonly CustomerTaxInvoiceService $customerTaxInvoiceService,
        private readonly AdminInvoicingService $adminInvoicingService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly AccountingAttachmentService $accountingAttachmentService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function createAccount(): never
    {
        $connection = $this->connection;
        $name = trim((string) ($this->request->post('name_ar') ?? ''));
        $parentId = (int) ($this->request->post('parent_id') ?? 0);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $this->siteContextService->flash('اكتب اسم الحساب من حرفين إلى 120 حرفًا.');
            $this->travelBookingService->redirect('/admin/accounting?view=accounts');
        }
        $connection->beginTransaction();
        try {
            if ($parentId > 0) {

                $q = $connection->table('accounting_accounts as a')
                    ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                    ->select('a.id', 'a.code', 'a.account_type', 'h.level')
                    ->where('a.id', $parentId)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $parent = $q->first(null, false);
                if (! $parent || (int) $parent['level'] >= 4) {
                    throw new \DomainException('اختر حسابًا أبًا من المستوى الأول إلى الثالث.');
                }

                $q = $connection->table('accounting_accounts as parent')
                    ->join('accounting_account_hierarchy as ph', 'ph.account_id', '=', 'parent.id')
                    ->leftJoin('accounting_account_hierarchy as ch', 'ch.parent_id', '=', 'parent.id')
                    ->leftJoin('accounting_accounts as child', 'child.id', '=', 'ch.account_id')
                    ->selectRaw(('COALESCE(MAX(CAST(SUBSTRING(child.code,'
                                                .'CHAR_LENGTH(parent.code)+1) AS ')
                    .'UNSIGNED)),0)')
                    ->where('parent.id', $parentId)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $next = (int) (array_values($q->first(null, []))[0] ?? false) + 1;
                if ($next > 99) {
                    throw new \DomainException('اكتمل عدد الحسابات الممكنة تحت هذا الحساب الأب.');
                }
                $code = (string) $parent['code']
                    .str_pad((string) $next, 2, '0', STR_PAD_LEFT);
                $type = (string) $parent['account_type'];
                $level = (int) $parent['level'] + 1;
                $connection->table('accounting_account_hierarchy')
                    ->where('account_id', $parentId)
                    ->update([
                        'is_group' => 1,
                    ]);
            } else {
                $type = (string) ($this->request->post('account_type') ?? '');
                if (! in_array($type, ['asset', 'liability', 'equity', 'revenue', 'expense'], true)) {
                    throw new \DomainException('اختر نوعًا صحيحًا للحساب الرئيسي.');
                }
                $q = $connection->table('accounting_accounts as a')
                    ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                    ->selectRaw('COALESCE(MAX(CAST(a.code AS UNSIGNED)),0)')
                    ->whereRaw('h.parent_id IS NULL')
                    ->where('h.level', 1)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $code = (string) ((int) (array_values($q->first(null, []))[0] ?? false) + 1);
                $level = 1;
            }
            $id = (int) $connection->table('accounting_accounts')
                ->insertGetId([
                    'code' => $code,
                    'name_ar' => $name,
                    'name_en' => $this->translations->forWrite(
                        $name, $this->request->post('name_en'),
                    ),
                    'account_type' => $type,
                ]);
            $connection->table('accounting_account_hierarchy')
                ->insert([
                    'account_id' => $id,
                    'parent_id' => $parentId ?: null,
                    'level' => $level,
                    'is_group' => 0,
                ]);
            $this->adminToolsService->adminAudit('accounting', $code, 'إضافة حساب مستوى '.$level);
            $connection->commit();
            $this->siteContextService->flash(
                'تمت إضافة الحساب '.$code.' في المستوى '
                    .$level
                    .'.'
            );
        } catch (\DomainException $e) {
            $connection->rollBack();
            $this->siteContextService->flash($e->getMessage());
        } catch (QueryException $e) {
            $connection->rollBack();
            if ((string) $e->getCode() === '23000') {
                $this->siteContextService->flash('رمز الحساب الناتج مستخدم؛ أعد المحاولة.');
            } else {
                throw $e;
            }
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $connection->rollBack();
            throw $e;
        }
        $this->travelBookingService->redirect('/admin/accounting?view=accounts');
        
    }
    public function updateAccount(): never
    {
        $connection = $this->connection;
        $id = (int) ($this->request->post('account_id') ?? 0);
        $name = trim((string) ($this->request->post('name_ar') ?? ''));
        $active = (($this->request->post('active') ?? null) !== null) ? 1 : 0;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $this->siteContextService->flash('اسم الحساب من حرفين إلى 120 حرفًا.');
            $this->travelBookingService->redirect('/admin/accounting?view=accounts');
        }

        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->select('a.id', 'a.name_ar', 'a.name_en', 'h.is_group')
            ->where('a.id', $id)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $account = $q->first(null, false);
        if (! $account) {
            $this->siteContextService->flash('الحساب غير موجود.');
            $this->travelBookingService->redirect('/admin/accounting?view=accounts');
        }
        if ((bool) $account['is_group'] && $active === 0) {
            $this->siteContextService->flash(
                ('لا يمكن إيقاف حساب تجميعي من هنا؛ أوقف الحسابات التفصيلية '
                    .'التابعة أولًا.')
            );
            $this->travelBookingService->redirect('/admin/accounting?view=accounts');
        }
        $connection->table('accounting_accounts')
            ->where('id', $id)
            ->update([
                'name_ar' => $name,
                'name_en' => $this->translations->forWrite(
                    $name, $this->request->post('name_en'),
                    $account['name_ar'], $account['name_en'],
                ),
                'active' => $active,
            ]);
        $this->adminToolsService->adminAudit('accounting', (string) $id, 'تعديل اسم الحساب وحالته');
        $this->siteContextService->flash('تم تحديث بيانات الحساب دون تغيير رمزه أو حركاته.');
        $this->travelBookingService->redirect('/admin/accounting?view=accounts');
        
    }
    public function saveExpense(): never
    {
        $this->saveAccountingEntry(AccountingEntryKind::Expense);
    }

    public function saveJournal(): never
    {
        $this->saveAccountingEntry(AccountingEntryKind::Journal);
    }

    public function savePayment(): never
    {
        $this->saveAccountingEntry(AccountingEntryKind::Payment);
    }

    public function saveReceipt(): never
    {
        $this->saveAccountingEntry(AccountingEntryKind::Receipt);
    }

    private function saveAccountingEntry(AccountingEntryKind $kind): never
    {
        $connection = $this->connection;
        if (in_array($kind, [AccountingEntryKind::Receipt, AccountingEntryKind::Payment], true)
            && (int) ($this->request->post('invoice_id') ?? 0) > 0) {
            $this->request->request->set('settlement_date', $this->request->post('entry_date') ?? '');
            $this->request->request->set('cash_account_id', $this->request->post('cash_account') ?? 0);
            $this->request->request->set('settlement_mode', $kind === AccountingEntryKind::Receipt ? 'receipt' : 'payment');
            $this->request->request->set('reference', $this->request->post('external_reference') ?? '');
            $this->request->request->set('payment_method', $this->request->post('payment_method') ?? 'unspecified');
            $this->request->request->set('return_view', 'invoices');
            $this->adminAccountingControlsService->settlement();
        }

        $date = (string) ($this->request->post('entry_date') ?? '');
        $description = trim((string) ($this->request->post('description') ?? ''));
        $party = trim(
            (string) ($this->request->post('party') ?? $this->request->post('supplier') ?? '')
        );
        $externalReference = trim((string) ($this->request->post('external_reference') ?? ''));
        $paymentMethod = (string) ($this->request->post('payment_method') ?? 'unspecified');
        $validPaymentMethods = ['cash', 'bank_transfer', 'cheque', 'card', 'electronic', 'other'];
        if (! $this->siteContextService->validDate($date)
            || mb_strlen($description) < 3
            || mb_strlen($description) > 250
            || mb_strlen($party) > 190
            || mb_strlen($externalReference) > 100
            || in_array($kind, [AccountingEntryKind::Receipt, AccountingEntryKind::Payment], true)
                && ! in_array($paymentMethod, $validPaymentMethods, true)) {
            $this->siteContextService->flash('راجع التاريخ والبيان واسم الطرف.');
            $this->travelBookingService->redirect(
                '/admin/accounting?view='
                    .$kind->view()
            );
        }
        if ($this->adminAccountingControlsService->accountingDateIsClosed($date)) {
            $this->siteContextService->flash(
                'لا يمكن الترحيل داخل فترة مقفلة. افتح الفترة من تبويب الإقفال أولًا.'
            );
            $this->travelBookingService->redirect(
                '/admin/accounting?view='
                    .$kind->view()
            );
        }
        $lines = [];
        $source = 'manual';
        $currencyCode = 'SAR';
        $exchangeRate = 1.0;
        if ($kind === AccountingEntryKind::Journal) {
            $currencyCode = strtoupper(trim((string) ($this->request->post('currency_code') ?? 'SAR')));
            $rate = filter_var($this->request->post('exchange_rate') ?? '1', FILTER_VALIDATE_FLOAT);

            $cq = $connection->table('accounting_currencies')
                ->selectRaw('1')
                ->where('currency_code', $currencyCode)
                ->where('active', 1)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (array_values($cq->first(null, []))[0] ?? false) || $rate === false || $rate <= 0 || $rate >
                1000000
                || $currencyCode === 'SAR' && abs((float) $rate - 1) > 1.0E-7) {
                $this->siteContextService->flash('اختر عملة مفعلة وسعر صرف صحيحًا مقابل الريال. سعر الريال يساوي 1.');
                $this->travelBookingService->redirect('/admin/accounting?view=journal');
            }
            $exchangeRate = (float) $rate;
            $posted = $this->request->post('lines') ?? [];
            $ids = $posted['account_id'] ?? [];
            $debits = $posted['debit'] ?? [];
            $credits = $posted['credit'] ?? [];
            $descriptions = $posted['description'] ?? [];
            $centers = $posted['cost_center_id'] ?? [];
            if (! is_array($centers)) {
                $centers = [];
            }
            if (! is_array($descriptions)) {
                $descriptions = [];
            }
            if (! is_array($ids) || ! is_array($debits) || ! is_array($credits)
                || count($ids) < 2
                || count($ids) > 50) {
                $this->siteContextService->flash('القيد يحتاج سطرين على الأقل وبحد أقصى 50 سطرًا.');
                $this->travelBookingService->redirect('/admin/accounting?view=journal');
            }
            $sumDebit = 0.0;
            $sumCredit = 0.0;
            $accountIds = [];
            foreach ($ids as $i => $id) {
                $accountId = filter_var($id, FILTER_VALIDATE_INT);
                $debitRaw = (string) ($debits[$i] ?? '');
                $creditRaw = (string) ($credits[$i] ?? '');
                $debit = $debitRaw === '' ? 0.0 : filter_var($debitRaw, FILTER_VALIDATE_FLOAT);
                $credit = $creditRaw === '' ? 0.0 : filter_var($creditRaw, FILTER_VALIDATE_FLOAT);
                if ($debit === false || $credit === false || $debit < 0 || $credit < 0
                    || $debit > 999999999
                    || $credit > 999999999
                    || $debit > 0 && $credit > 0) {
                    $this->siteContextService->flash('راجع الحسابات والمبالغ المدينة والدائنة في القيد.');
                    $this->travelBookingService->redirect('/admin/accounting?view=journal');
                }
                if ($debit == 0.0 && $credit == 0.0) {
                    continue;
                }
                if (! $accountId) {
                    $this->siteContextService->flash('اختر حسابًا لكل سطر يحتوي مبلغًا.');
                    $this->travelBookingService->redirect('/admin/accounting?view=journal');
                }
                $accountIds[] = (int) $accountId;
                $sumDebit += (float) $debit;
                $sumCredit += (float) $credit;
                $lineDescription = is_scalar($descriptions[$i] ?? null) ? trim((string) ($descriptions[$i] ??
                    '')) : '';
                if (mb_strlen($lineDescription) > 250) {
                    $this->siteContextService->flash('بيان السطر لا يمكن أن يتجاوز 250 حرفًا.');
                    $this->travelBookingService->redirect('/admin/accounting?view=journal');
                }
                $centerRaw = filter_var($centers[$i] ?? 0, FILTER_VALIDATE_INT);
                $center = $centerRaw ? (int) $centerRaw : null;
                if ($center) {

                    $cc = $connection->table('accounting_cost_centers')
                        ->selectRaw('1')
                        ->where('id', $center)
                        ->where('active', 1)
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    if (! (array_values($cc->first(null, []))[0] ?? false)) {
                        $this->siteContextService->flash('اختر مركز تكلفة نشطًا.');
                        $this->travelBookingService->redirect('/admin/accounting?view=journal');
                    }
                }
                $lines[] = [
                    (int) $accountId,
                    number_format(round((float) $debit * $exchangeRate, 2), 2, '.', ''),
                    number_format(round((float) $credit * $exchangeRate, 2), 2, '.', ''),
                    $center,
                    $currencyCode === 'SAR' ? null : number_format((float) $debit, 4, '.', ''),
                    $currencyCode === 'SAR' ? null : number_format((float) $credit, 4, '.', ''),
                    $lineDescription !== '' ? $lineDescription : null,
                ];
            }
            $uniqueIds = array_values(array_unique($accountIds));
            if (count($lines) < 2 || $sumDebit <= 0
                || abs($sumDebit - $sumCredit) > 0.005) {
                $this->siteContextService->flash('القيد غير متوازن. يجب أن يساوي مجموع المدين مجموع الدائن.');
                $this->travelBookingService->redirect('/admin/accounting?view=journal');
            }
            $baseDebit = array_sum(array_map(fn ($line) => (float) $line[1], $lines));
            $baseCredit = array_sum(array_map(fn ($line) => (float) $line[2], $lines));
            if (abs($baseDebit - $baseCredit) > 0.005) {
                $this->siteContextService->flash(
                    'بعد تحويل العملة إلى الريال ظهر فرق تقريبي. راجع سعر الصرف والمبالغ.'
                );
                $this->travelBookingService->redirect('/admin/accounting?view=journal');
            }
            $q = $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h',
                    'h.account_id', '=', 'a.id')
                ->where('a.active', 1)
                ->where('h.is_group', 0)
                ->whereIn('a.id',
                    $uniqueIds)
                ->selectRaw('COUNT(*) AS matching_accounts')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((int) (array_values($q->first(null, []))[0] ?? false) !== count($uniqueIds)) {
                $this->siteContextService->flash('اختر حسابات نشطة من دليل الحسابات.');
                $this->travelBookingService->redirect('/admin/accounting?view=journal');
            }
            $source = 'manual';
        } else {
            $amount = filter_var($this->request->post('amount') ?? null, FILTER_VALIDATE_FLOAT);
            $cashId = filter_var($this->request->post('cash_account') ?? null, FILTER_VALIDATE_INT);
            $otherId = filter_var(
                $this->request->post($kind === AccountingEntryKind::Receipt ? 'credit_account' : 'debit_account') ??
                    null,
                FILTER_VALIDATE_INT
            );
            if ($amount === false || $amount <= 0 || $amount > 999999999 || ! $cashId
                || ! $otherId
                || $cashId === $otherId) {
                $this->siteContextService->flash('راجع المبلغ والحسابات في السند.');
                $this->travelBookingService->redirect(
                    '/admin/accounting?view='
                        .$kind->view()
                );
            }

            $q = $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                ->select('a.id', 'a.code', 'a.account_type')
                ->where('a.active', 1)
                ->where('h.is_group', 0)
                ->whereRaw('a.id IN (?,?)', [$cashId, $otherId])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $selected = $q->all();
            $byId = [];
            foreach ($selected as $row) {
                $byId[(int) $row['id']] = $row;
            }
            if (count($byId) !== 2 || $byId[(int) $cashId]['account_type'] !== 'asset'
                || ! str_starts_with((string) $byId[(int) $cashId]['code'], '11')) {
                $this->siteContextService->flash('اختر حساب صندوق أو بنك نشطًا، وحساب الطرف المقابل.');
                $this->travelBookingService->redirect(
                    '/admin/accounting?view='
                        .$kind->view()
                );
            }
            if ($kind === AccountingEntryKind::Receipt) {
                $source = 'receipt';
                $lines = [
                    [$cashId, number_format((float) $amount, 2, '.', ''), '0.00'],
                    [$otherId, '0.00', number_format((float) $amount, 2, '.', '')],
                ];
            } else {
                $source = $kind->source();
                if ($kind === AccountingEntryKind::Expense
                    && $byId[(int) $otherId]['account_type'] !== 'expense') {
                    $this->siteContextService->flash('سند المصروف يحتاج حساب مصروفات.');
                    $this->travelBookingService->redirect('/admin/accounting?view=payment');
                }
                $lines = [
                    [$otherId, number_format((float) $amount, 2, '.', ''), '0.00'],
                    [$cashId, '0.00', number_format((float) $amount, 2, '.', '')],
                ];
            }
        }
        $connection->beginTransaction();
        try {
            $entryId = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => $description,
                    'source_type' => $source,
                    'supplier' => $party ?: null,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                    'currency_code' => $currencyCode,
                    'exchange_rate' => number_format($exchangeRate, 8, '.', ''),
                ]);

            foreach ($lines as $line) {
                while (count($line) < 7) {
                    $line[] = null;
                }
                $insertLine = $connection->table('accounting_lines')
                    ->insert(array_combine([
                        'entry_id',
                        'account_id',
                        'debit',
                        'credit',
                        'cost_center_id',
                        'foreign_debit',
                        'foreign_credit',
                        'line_description',
                    ], array_merge([$entryId], $line)));
            }
            $voucherId = null;
            if (in_array($source, ['receipt', 'payment'], true)) {
                $voucherId = AccountingVoucherRegistry::record($connection, [
                    'voucher_type' => $source,
                    'voucher_date' => $date,
                    'party_name' => $party,
                    'description' => $description,
                    'amount' => $amount,
                    'currency_code' => $currencyCode,
                    'payment_method' => $paymentMethod,
                    'cash_account_id' => $cashId,
                    'entry_id' => $entryId,
                    'external_reference' => $externalReference,
                    'source_kind' => 'manual',
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            }
            $this->adminToolsService->adminAudit(
                'accounting',
                (string) $entryId,
                match ($source) {
                    'receipt' => 'تسجيل سند قبض',
                    'payment' => 'تسجيل سند صرف',
                    'expense' => 'تسجيل سند مصروف',
                    default => 'تسجيل قيد يومية',
                }
            );
            $this->accountingAttachmentService->storeFromRequest($connection, $this->request, [
                'entry_id' => $entryId,
                'voucher_id' => $voucherId,
            ]);
            $connection->commit();
            $this->siteContextService->flash(
                match ($source) {
                    'receipt' => 'تم حفظ سند القبض والقيد المتوازن.',
                    'payment' => 'تم حفظ سند الصرف والقيد المتوازن.',
                    'expense' => 'تم حفظ سند المصروف والقيد المتوازن.',
                    default => 'تم حفظ القيد المتوازن.',
                }
            );
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $connection->rollBack();
            throw $e;
        }
        $this->travelBookingService->redirect(
            '/admin/accounting?view='
                .$kind->view()
        );
    }

    public function accountingRender(): array
    {
        $panels = [];
        $connection = $this->connection;
        $view = (string) ($this->request->query('view') ?? 'overview');
        $from = (string) ($this->request->query('from') ?? date('Y-m-01'));
        $to = (string) ($this->request->query('to') ?? date('Y-m-d'));
        if (! $this->siteContextService->validDate($from)) {
            $from = date('Y-m-01');
        }
        if (! $this->siteContextService->validDate($to)) {
            $to = date('Y-m-d');
        }
        $journalFrom = trim((string) ($this->request->query('from') ?? ''));
        $journalTo = trim((string) ($this->request->query('to') ?? ''));
        if (! $this->siteContextService->validDate($journalFrom)) {
            $journalFrom = '';
        }
        if (! $this->siteContextService->validDate($journalTo)) {
            $journalTo = '';
        }

        $q = $connection->table('accounting_entries as e')
            ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->selectRaw(('COALESCE(SUM(CASE WHEN a.account_type=\'revenue\' THEN '
                            .'l.credit-l.debit ')
            .'ELSE 0 END),0) income, COALESCE(SUM(CASE WHEN '
            .'a.account_type=\'expense\' THEN l.debit-l.credit ELSE 0 END),0) '
            .'expenses, COUNT(DISTINCT e.id) entries')
            ->whereRaw('e.entry_date BETWEEN ? AND ?', [$from, $to])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $totals = $q->first(null, false);

        $hotelQ = $connection->table('accounting_entries as e')
            ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->selectRaw('COALESCE(SUM(l.credit-l.debit),0)')
            ->whereRaw('a.code=\'4200\' AND e.entry_date BETWEEN ? AND ?', [$from, $to])
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        $flightQ = $connection->table('accounting_entries as e')
            ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->selectRaw('COALESCE(SUM(l.credit-l.debit),0)')
            ->whereRaw('a.code=\'4100\' AND e.entry_date BETWEEN ? AND ?', [$from, $to])
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $responseData = [];
        $responseData['accounting-subnav'] = true;
        foreach ([
            'overview' => 'الملخص',
            'accounts' => 'دليل الحسابات',
            'journal' => 'قيود اليومية',
            'ledger' => 'دفتر الأستاذ',
            'trial' => 'ميزان المراجعة',
            'statements' => 'القوائم المالية',
            'invoices' => 'الفواتير',
            'commissions' => 'العمولات',
            'receipt' => 'سند قبض',
            'payment' => 'سند صرف',
            'tax' => 'تقرير VAT',
            'bank' => 'مطابقة البنك',
            'controls' => 'الإقفال والعكس',
            'dimensions' => 'مراكز التكلفة والعملات',
            'completion' => 'مطابقة الأرصدة',
            'fx' => 'إعادة تقييم العملات',
            'assets' => 'الأصول والإهلاك',
            'payroll' => 'الرواتب',
            'settings' => 'إعدادات الضريبة',
        ] as $key => $label) {
            $responseData['label-rows1'][] = [
                'view' => $view ?? null,
                'key' => $key ?? null,
                'siteContextService' => $this->siteContextService,
                'label' => $label ?? null,
            ];
        }
        $responseData['accounting-period'] = [
            'view' => $view ?? null,
            'siteContextService' => $this->siteContextService,
            'input' => $this->request,
            'from' => $view === 'journal' ? $journalFrom : ($from ?? null),
            'to' => $view === 'journal' ? $journalTo : ($to ?? null),
        ];
        $panels[] = $this->views->make(
            'admin.accounting-post.accounting-render.panel',
            ['sections' => $responseData ?? []],
        );
        if ($view === 'statements') {
            array_push($panels, ...$this->adminAccountingService->accountingRenderStatements($connection, $from, $to));

            return $panels;
        }
        if ($view === 'invoices') {
            array_push($panels, ...$this->accountingInvoicePostService->accountingInvoicesRender());

            return $panels;
        }
        if ($view === 'commissions') {
            array_push($panels, ...$this->adminInvoicingService->accountingCommissionsRender($from, $to));

            return $panels;
        }
        if ($view === 'settings') {
            array_push($panels, ...$this->adminInvoicingService->accountingInvoiceSettingsRender());

            return $panels;
        }
        if (in_array($view, ['completion', 'fx', 'assets', 'payroll'], true)) {
            $section = $this->adminAccountingCompletionService->accountingCompletionRender($connection, $view);
            if ($section) {
                return [...$panels, ...$section];
            }
        }
        if (in_array($view, ['controls', 'bank', 'tax', 'dimensions'], true)) {
            $section = $this->adminAccountingControlsService->accountingControlsRender($connection, $view, $from, $to);
            if ($section) {
                return [...$panels, ...$section];
            }
        }
        $panels[] = $this->views->make(
            'admin.accounting-post.accounting-render.admin-stats',
            [
                'adminToolsService' => $this->adminToolsService,
                'travelBookingService' => $this->travelBookingService,
                'totals' => $totals ?? null,
                'flightQ' => $flightQ ?? null,
                'hotelQ' => $hotelQ ?? null,
            ]
        );
        if ($view === 'accounts') {
            array_push($panels, ...$this->adminAccountingService->accountingRenderChart($connection));

            return $panels;
        }
        if ($view === 'ledger') {
            array_push($panels, ...$this->adminAccountingService->accountingRenderLedger($connection, $from, $to));

            return $panels;
        }
        if ($view === 'trial') {
            array_push($panels, ...$this->adminAccountingService->accountingRenderTrialBalance($connection, $from, $to));

            return $panels;
        }
        $journalEntryId = 0;
        $voucherEntryId = 0;
        if ($view === 'journal' && trim((string) $this->request->query('entry')) !== '') {
            try {
                $journalEntryId = (int) \Illuminate\Support\Facades\Crypt::decryptString(
                    (string) $this->request->query('entry')
                );
            } catch (\Throwable) {
                $journalEntryId = 0;
            }
        }
        if (in_array($view, ['receipt', 'payment'], true)
            && trim((string) $this->request->query('voucher')) !== '') {
            try {
                $voucherEntryId = (int) \Illuminate\Support\Facades\Crypt::decryptString(
                    (string) $this->request->query('voucher')
                );
            } catch (\Throwable) {
                $voucherEntryId = 0;
            }
        }
        if (in_array($view, ['journal', 'receipt', 'payment', 'expenses'], true)
            && ! (($view === 'journal' && $journalEntryId > 0)
                || (in_array($view, ['receipt', 'payment'], true) && $voucherEntryId > 0))) {
            array_push($panels, ...$this->accountingRenderEntryForm($view));
        }
        $where = $view === 'journal' ? '1=1' : 'e.entry_date BETWEEN ? AND ?';
        $params = $view === 'journal' ? [] : [$from, $to];
        if ($view === 'journal') {
            if ($journalFrom !== '') {
                $where .= ' AND e.entry_date >= ?';
                $params[] = $journalFrom;
            }
            if ($journalTo !== '') {
                $where .= ' AND e.entry_date <= ?';
                $params[] = $journalTo;
            }
            $entryType = trim((string) ($this->request->query('entry_type') ?? ''));
            $validEntryTypes = [
                'manual', 'reversal', 'asset_depreciation', 'invoice_sale', 'invoice_purchase', 'asset_purchase_invoice',
                'receipt', 'booking', 'settlement', 'payment', 'expense', 'invoice_credit',
                'invoice_debit', 'fx_revaluation', 'payroll',
            ];
            if (in_array($entryType, $validEntryTypes, true)) {
                $where .= ' AND e.source_type = ?';
                $params[] = $entryType;
            }

            $invoiceFilter = trim((string) ($this->request->query('invoice') ?? ''));
            if ($invoiceFilter !== '') {
                $where .= ' AND (EXISTS (SELECT 1 FROM accounting_invoices ai '
                    .'WHERE ai.journal_entry_id=e.id AND '
                    .'(ai.invoice_number LIKE ? OR ai.counterparty_name LIKE ?)) '
                    .'OR EXISTS (SELECT 1 FROM accounting_invoice_settlements ais '
                    .'JOIN accounting_invoices asi ON asi.id=ais.invoice_id '
                    .'WHERE ais.entry_id=e.id AND '
                    .'(asi.invoice_number LIKE ? OR asi.counterparty_name LIKE ?)))';
                $invoiceLike = '%'.$invoiceFilter.'%';
                array_push($params, $invoiceLike, $invoiceLike, $invoiceLike, $invoiceLike);
            }

            $search = trim((string) ($this->request->query('search') ?? ''));
            if ($search !== '') {
                $where .= ' AND (CAST(e.id AS CHAR) LIKE ? OR e.description LIKE ? '
                    .'OR e.supplier LIKE ? OR e.source_id LIKE ? OR EXISTS (SELECT 1 FROM accounting_lines sl '
                    .'JOIN accounting_accounts sa ON sa.id=sl.account_id '
                    .'WHERE sl.entry_id=e.id AND (sl.line_description LIKE ? '
                    .'OR sa.code LIKE ? OR sa.name_ar LIKE ?)))';
                $searchLike = '%'.$search.'%';
                array_push($params, $searchLike, $searchLike, $searchLike, $searchLike,
                    $searchLike, $searchLike, $searchLike);
            }
        }
        if ($view === 'receipt') {
            $where .= " AND (e.source_type IN ('receipt','booking') OR (e.source_type='settlement' AND "
                .'EXISTS (SELECT 1 FROM accounting_invoice_settlements s WHERE s.entry_id=e.id '
                    ."AND s.settlement_kind='receipt')))";
        } elseif ($view === 'payment' || $view === 'expenses') {
            $where .= " AND (e.source_type IN ('payment','expense') OR (e.source_type='settlement' AND "
                .'EXISTS (SELECT 1 FROM accounting_invoice_settlements s WHERE s.entry_id=e.id '
                    ."AND s.settlement_kind IN ('payment','supplier_refund'))))";
        }
        if (($view === 'journal' && $journalEntryId > 0)
            || (in_array($view, ['receipt', 'payment'], true) && $voucherEntryId > 0)) {
            $detailEntryId = $view === 'journal' ? $journalEntryId : $voucherEntryId;
            $entry = $connection->table('accounting_entries as e')
                ->select('e.id', 'e.entry_date', 'e.description', 'e.description_en', 'e.source_type', 'e.supplier',
                    'e.created_by', 'e.currency_code', 'e.exchange_rate', 'e.created_at')
                ->where('e.id', $detailEntryId)
                ->whereRaw($where, $params)
                ->first();
            if ($entry) {
                $entryLines = $connection->table('accounting_lines as l')
                    ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                    ->leftJoin('accounting_cost_centers as cc', 'cc.id', '=', 'l.cost_center_id')
                    ->select('l.account_id', 'a.code', 'a.name_ar', 'a.name_en', 'l.debit', 'l.credit', 'l.line_description', 'l.line_description_en',
                        'cc.code as cost_center_code', 'cc.name_ar as cost_center_name')
                    ->where('l.entry_id', $detailEntryId)
                    ->orderBy('l.id')
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $entryTotals = [
                    'debit' => (float) $entryLines->sum('debit'),
                    'credit' => (float) $entryLines->sum('credit'),
                ];
                $voucher = null;
                $invoiceSlug = null;
                if (in_array($view, ['receipt', 'payment'], true)) {
                    $voucher = (array) ($connection->table('accounting_vouchers as v')
                        ->leftJoin('accounting_accounts as ca', 'ca.id', '=', 'v.cash_account_id')
                        ->select('v.*', 'ca.code as cash_account_code', 'ca.name_ar as cash_account_name_ar',
                            'ca.name_en as cash_account_name_en')
                        ->where('v.entry_id', $detailEntryId)
                        ->first() ?? []);
                    if (! $voucher) {
                        $settlement = (array) ($connection->table('accounting_invoice_settlements')
                            ->where('entry_id', $detailEntryId)
                            ->first() ?? []);
                        $cashLine = $entryLines->first(static fn (array $line): bool =>
                            str_starts_with((string) ($line['code'] ?? ''), '11')
                        );
                        $voucher = [
                            'voucher_type' => $view,
                            'reference_number' => ($view === 'receipt' ? 'RCV-' : 'PAY-')
                                .substr((string) $entry->entry_date, 0, 4).'-'.str_pad((string) $detailEntryId, 6, '0', STR_PAD_LEFT),
                            'voucher_date' => $entry->entry_date,
                            'party_name' => $entry->supplier,
                            'description' => $entry->description,
                            'description_en' => $entry->description_en,
                            'amount' => $settlement['amount'] ?? $entryTotals['debit'],
                            'currency_code' => $entry->currency_code ?: 'SAR',
                            'payment_method' => 'unspecified',
                            'cash_account_id' => (int) ($settlement['cash_account_id'] ?? $cashLine['account_id'] ?? 0),
                            'invoice_id' => (int) ($settlement['invoice_id'] ?? 0),
                            'external_reference' => $settlement['reference'] ?? null,
                            'cash_account_code' => $cashLine['code'] ?? null,
                            'cash_account_name_ar' => $cashLine['name_ar'] ?? null,
                            'cash_account_name_en' => $cashLine['name_en'] ?? null,
                        ];
                    }
                    if ($voucher && ! empty($voucher['invoice_id'])) {
                        $invoiceSlug = $this->customerTaxInvoiceService->ensureInvoiceSlug(
                            (int) $voucher['invoice_id']
                        );
                        $invoice = (array) ($connection->table('accounting_invoices')
                            ->where('id', $voucher['invoice_id'])
                            ->first(['invoice_type', 'invoice_number', 'counterparty_name', 'grand_total'])
                            ?? []);
                        $invoice['currency_code'] = $voucher['currency_code'] ?? 'SAR';
                        $voucher['invoice_number'] = (string) ($invoice['invoice_number'] ?? '');
                        $englishDescription = trim((string) ($voucher['description_en'] ?? ''));
                        if ($this->siteContextService->currentLanguage() === 'en'
                            && ($englishDescription === '' || preg_match('/\\p{Arabic}/u', $englishDescription))) {
                            $voucher['description_en'] = AccountingVoucherRegistry::invoiceSettlementDescription(
                                $invoice,
                                (string) ($voucher['voucher_type'] ?? $view),
                                (float) ($voucher['amount'] ?? 0),
                                (string) ($voucher['payment_method'] ?? 'unspecified'),
                                $voucher['external_reference'] ?? null,
                                'en',
                            );
                        }
                    }
                } elseif ($view === 'journal') {
                    $linkedInvoiceId = (int) ($connection->table('accounting_invoices')
                        ->where('journal_entry_id', $detailEntryId)->value('id') ?? 0);
                    if (! $linkedInvoiceId) {
                        $linkedInvoiceId = (int) ($connection->table('accounting_invoice_settlements')
                            ->where('entry_id', $detailEntryId)->value('invoice_id') ?? 0);
                    }
                    if ($linkedInvoiceId > 0) {
                        $invoiceSlug = $this->customerTaxInvoiceService->ensureInvoiceSlug($linkedInvoiceId);
                    }
                }
                $detailViewName = in_array($view, ['receipt', 'payment'], true)
                    ? 'admin.accounting-post.accounting-render.voucher-detail'
                    : 'admin.accounting-post.accounting-render.journal-detail';
                $detailViewData = [
                    'entry' => (array) $entry,
                    'attachments' => $this->accountingAttachmentService->forDocuments($connection, [
                        'entry_id' => $detailEntryId,
                        'voucher_id' => (int) ($voucher['id'] ?? 0),
                        'invoice_id' => (int) ($voucher['invoice_id'] ?? $linkedInvoiceId ?? 0),
                    ]),
                    'entryLines' => $entryLines,
                    'entryTotals' => $entryTotals,
                    'voucher' => $voucher,
                    'invoiceSlug' => $invoiceSlug,
                    'linkedInvoiceId' => $view === 'journal' ? ($linkedInvoiceId ?? 0) : 0,
                    'companySettings' => $this->adminInvoicingService->accountingInvoiceSettings(),
                    'detailTitle' => $view === 'journal'
                        ? ($this->siteContextService->currentLanguage() === 'en' ? 'Journal entry details' : 'تفاصيل القيد اليومي')
                        : ($view === 'receipt'
                            ? ($this->siteContextService->currentLanguage() === 'en' ? 'Receipt voucher details' : 'تفاصيل سند القبض')
                            : ($this->siteContextService->currentLanguage() === 'en' ? 'Payment voucher details' : 'تفاصيل سند الصرف')),
                    'returnLabel' => $view === 'journal'
                        ? ($this->siteContextService->currentLanguage() === 'en' ? 'Back to journal entries' : 'العودة إلى القيود اليومية')
                        : ($view === 'receipt'
                            ? ($this->siteContextService->currentLanguage() === 'en' ? 'Back to receipt vouchers' : 'العودة إلى سندات القبض')
                            : ($this->siteContextService->currentLanguage() === 'en' ? 'Back to payment vouchers' : 'العودة إلى سندات الصرف')),
                    'isEnglish' => $this->siteContextService->currentLanguage() === 'en',
                    'adminAccountingService' => $this->adminAccountingService,
                    'siteContextService' => $this->siteContextService,
                    'travelBookingService' => $this->travelBookingService,
                    'entryToken' => (string) ($this->request->query($view === 'journal' ? 'entry' : 'voucher') ?? ''),
                    'backQuery' => array_filter([
                        'view' => $view,
                        'from' => $view === 'journal' ? $journalFrom : $from,
                        'to' => $view === 'journal' ? $journalTo : $to,
                        'entry_type' => $this->request->query('entry_type'),
                        'invoice' => $this->request->query('invoice'),
                        'search' => $this->request->query('search'),
                    ], static fn ($value) => $value !== null && $value !== ''),
                ];
                if ($voucher) {
                    $cashId = (int) ($voucher['cash_account_id'] ?? 0);
                    $voucher['payment_method'] = AccountingVoucherRegistry::accountPaymentMethod([
                        'code' => $voucher['cash_account_code'] ?? '',
                        'name_ar' => $voucher['cash_account_name_ar'] ?? '',
                        'name_en' => $voucher['cash_account_name_en'] ?? '',
                    ], $voucher['payment_method'] ?? 'unspecified');
                    $detailViewData['voucher'] = $voucher;
                    $preferredCounterPrefix = ! empty($voucher['invoice_id'])
                        ? ($view === 'receipt' ? '12' : '22')
                        : null;
                    $detailViewData['counterAccount'] = $preferredCounterPrefix
                        ? $entryLines->first(static fn (array $line): bool =>
                            str_starts_with((string) ($line['code'] ?? ''), $preferredCounterPrefix)
                        )
                        : null;
                    $detailViewData['counterAccount'] ??= $entryLines->first(
                        static fn (array $line): bool => (int) ($line['account_id'] ?? 0) !== $cashId
                    );
                }
                $panels[] = $this->views->make($detailViewName, $detailViewData);

                return $panels;
            }
        }
        if (in_array($view, ['journal', 'receipt', 'payment'], true)) {
            $entryQuery = $connection->table('accounting_entries as e');
            if (in_array($view, ['receipt', 'payment'], true)) {
                $entryQuery->join('accounting_vouchers as v', 'v.entry_id', '=', 'e.id')
                    ->leftJoin('accounting_invoices as i', 'i.id', '=', 'v.invoice_id')
                    ->leftJoin('accounting_accounts as ca', 'ca.id', '=', 'v.cash_account_id');
            }
            $entryQuery->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->select('e.id', 'e.entry_date', 'e.description', 'e.description_en', 'e.source_type', 'e.supplier',
                    'e.created_by')
                ->selectRaw('COALESCE(SUM(l.debit), 0) as total_debit, '
                    .'COALESCE(SUM(l.credit), 0) as total_credit, COUNT(l.id) as line_count')
                ->when(in_array($view, ['receipt', 'payment'], true), static function ($query): void {
                    $query->addSelect('v.reference_number as voucher_number', 'v.voucher_type', 'v.payment_method', 'v.amount as voucher_amount',
                        'v.party_name as voucher_party', 'v.invoice_id', 'i.invoice_number',
                        'ca.code as voucher_cash_code', 'ca.name_ar as voucher_cash_name_ar',
                        'ca.name_en as voucher_cash_name_en');
                })
                ->whereRaw($where, $params)
                ->groupBy('e.id', 'e.entry_date', 'e.description', 'e.source_type', 'e.supplier',
                    'e.description_en', 'e.created_by');
            if (in_array($view, ['receipt', 'payment'], true)) {
                $entryQuery->groupBy('v.reference_number', 'v.voucher_type', 'v.payment_method', 'v.amount', 'v.party_name', 'v.invoice_id', 'i.invoice_number',
                    'ca.code', 'ca.name_ar', 'ca.name_en');
            }
            $entries = $entryQuery->orderByDesc('e.entry_date')->orderByDesc('e.id')->limit(500)
                ->get()
                ->map(static function (object $row): array {
                    $item = (array) $row;
                    if (isset($item['voucher_type'])) {
                        $item['payment_method'] = AccountingVoucherRegistry::accountPaymentMethod([
                            'code' => $item['voucher_cash_code'] ?? '',
                            'name_ar' => $item['voucher_cash_name_ar'] ?? '',
                            'name_en' => $item['voucher_cash_name_en'] ?? '',
                        ], $item['payment_method'] ?? 'unspecified');
                    }
                    $item['entry_token'] = \Illuminate\Support\Facades\Crypt::encryptString((string) $item['id']);

                    return $item;
                });
            $listingTitles = $this->siteContextService->currentLanguage() === 'en'
                ? ['journal' => 'Journal entries', 'receipt' => 'Receipt vouchers', 'payment' => 'Payment vouchers']
                : ['journal' => 'سجل قيود اليومية', 'receipt' => 'سجل سندات القبض', 'payment' => 'سجل سندات الصرف'];
            $panels[] = $this->views->make('admin.accounting-post.accounting-render.journal-index', [
                'entries' => $entries,
                'isEnglish' => $this->siteContextService->currentLanguage() === 'en',
                'listingTitle' => $listingTitles[$view],
                'detailView' => $view,
                'detailTokenParam' => $view === 'journal' ? 'entry' : 'voucher',
                'adminAccountingService' => $this->adminAccountingService,
                'siteContextService' => $this->siteContextService,
                'travelBookingService' => $this->travelBookingService,
            ]);

            return $panels;
        }
        if ($view === 'receipt') {
            $where .= " AND (e.source_type IN ('receipt','booking') OR (e.source_type='settlement' AND "
                .'EXISTS (SELECT 1 FROM accounting_invoice_settlements s WHERE s.entry_id=e.id '
                    ."AND s.settlement_kind='receipt')))";
        } elseif ($view === 'payment' || $view === 'expenses') {
            $where .= " AND e.source_type IN ('payment','expense')";
        }
        $q = $connection->table('accounting_entries as e')
            ->join('accounting_lines as l', 'l.entry_id', '=',
                'e.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->leftJoin('accounting_cost_centers as cc', 'cc.id', '=', 'l.cost_center_id')
            ->select('e.id', 'e.entry_date',
                'e.description', 'e.description_en', 'e.source_type', 'e.supplier', 'e.created_by', 'a.code', 'a.name_ar',
                'l.debit',
                'l.credit', 'l.line_description', 'l.line_description_en', 'cc.code as cost_center_code',
                'cc.name_ar as cost_center_name')
            ->whereRaw($where, $params)
            ->orderByDesc('e.entry_date')
            ->orderByDesc('e.id')
            ->when($view !== 'journal', static fn ($builder) => $builder->limit(500))
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $english = $this->siteContextService->currentLanguage() === 'en';
        $heading = $english ? match ($view) {
            'receipt' => 'Receipt transactions',
            'payment', 'expenses' => 'Payment transactions',
            'journal' => 'Journal entries',
            default => 'Latest transactions',
        } : match ($view) {
            'receipt' => 'سجل سندات القبض',
            'payment', 'expenses' => 'سجل سندات الصرف',
            'journal' => 'سجل قيود اليومية',
            default => 'أحدث الحركات',
        };
        $responseData = [];
        $responseData['box'] = ['heading' => $heading ?? null, 'q' => $q ?? null];
        foreach ($q as $line) {
            $responseData['line-rows1'][] = [
                'line' => $line ?? null,
                'adminAccountingService' => $this->adminAccountingService,
                'siteContextService' => $this->siteContextService,
                'travelBookingService' => $this->travelBookingService,
                'isEnglish' => $english,
            ];
        }
        $responseData['tr-2'] = ['q' => $q ?? null];
        $panels[] = $this->views->make(
            'admin.accounting-post.accounting-render.panel-3',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function accountingRenderEntryForm(string $view): array
    {
        $panels = [];
        $view = $view === 'expenses' ? 'payment' : $view;
        if ($view === 'journal') {
            $options = $this->views->make(
                'admin.accounting-post.accounting-render-entry-form.option',
                ['adminAccountingService' => $this->adminAccountingService]
            );
            $panels[] = $this->views->make(
                'admin.accounting-post.accounting-render-entry-form.box',
                [
                    'siteContextService' => $this->siteContextService,
                    'adminAccountingControlsService' => $this->adminAccountingControlsService,
                    'options' => $options ?? null,
                ]
            );

            return $panels;
        }
        $receipt = $view === 'receipt';
        $panels[] = $this->views->make(
            'admin.accounting-post.accounting-render-entry-form.box-2',
            [
                'receipt' => $receipt ?? null,
                'siteContextService' => $this->siteContextService,
                'adminInvoicingService' => $this->adminInvoicingService,
                'adminAccountingService' => $this->adminAccountingService,
            ]
        );

        return $panels;
    }

}
