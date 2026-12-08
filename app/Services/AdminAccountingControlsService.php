<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class AdminAccountingControlsService
{
    public function __construct(
        private readonly CatalogTranslations $translations,
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly AdminBankReconciliationService $adminBankReconciliationService,
        private readonly AdminInvoicingService $adminInvoicingService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly XlsxExportService $xlsxExportService,
        private readonly Request $request,
        private readonly AccountingAttachmentService $accountingAttachmentService,
        private readonly Factory $views,
    ) {}

    public function accountingAdjustmentParts(array $base, float $net): array
    {
        $result = [];
        $remaining = round($net, 2);
        $baseNet = array_sum(array_map(fn ($r) => (float) $r['net_amount'], $base));
        foreach ($base as $index => $row) {
            $part = $index === array_key_last($base) ? $remaining : round($baseNet > 0 ? $net * (float) $row['net_amount'] / $baseNet : 0, 2);
            $part = min($remaining, max(0, $part));
            $result[] = [(int) $row['account_id'], $part];
            $remaining = round($remaining - $part, 2);
        }

        return $result;
    }

    public function accountingAssertOpenDate(string $date): void
    {
        if ($this->accountingDateIsClosed($date)) {
            throw new \DomainException(
                ('التاريخ يقع داخل فترة محاسبية مقفلة. افتح الفترة بصلاحية '
                    .'الإدارة قبل الترحيل.')
            );
        }
    }

    public function savePeriod(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->saveAccountingPeriod($connection)
        );
    }

    private function saveAccountingPeriod(ConnectionInterface $connection): void
    {
            $start = (string) ($this->request->post('period_start') ?? '');
            $end = (string) ($this->request->post('period_end') ?? '');
            $note = trim((string) ($this->request->post('note') ?? ''));
            if (! $this->siteContextService->validDate($start)
                || ! $this->siteContextService->validDate($end)
                || $start > $end
                || mb_strlen($note) > 250) {
                throw new \DomainException('راجع تاريخ بداية ونهاية الفترة وملاحظتها.');
            }
            $connection->beginTransaction();

            $q = $connection->table('accounting_periods')
                ->select('id')
                ->where('period_start', '<=', $end)
                ->where('period_end', '>=', $start)
                ->where('period_state', 'closed')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('الفترة تتداخل مع فترة مقفلة سابقًا.');
            }

            $q = $connection->table('accounting_periods')
                ->upsert([
                    'period_start' => $start,
                    'period_end' => $end,
                    'period_state' => 'closed',
                    'note' => $note ?: null,
                    'closed_by' => $this->adminAccountingService->accountingActor(),
                    'closed_at' => $connection->raw('NOW()'),
                ], ['period_start'], [
                    'period_end',
                    'period_state' => 'closed',
                    'note',
                    'closed_by',
                    'closed_at' => $connection->raw('NOW()'),
                    'reopened_by' => null,
                    'reopened_at' => null,
                ]);
            $this->adminToolsService->adminAudit(
                'accounting_period',
                $start,
                'إقفال الفترة '.$start.' إلى '.$end
            );
            $connection->commit();
            $this->siteContextService->flash('تم إقفال الفترة ومنع الترحيل داخلها.');
            
    }
    public function reopenPeriod(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->reopenAccountingPeriod($connection)
        );
    }

    private function reopenAccountingPeriod(ConnectionInterface $connection): void
    {
            $id = (int) ($this->request->post('period_id') ?? 0);

            $q = $connection->table('accounting_periods')
                ->where('id', $id)
                ->where('period_state', 'closed')
                ->update([
                    'period_state' => 'open',
                    'reopened_by' => $this->adminAccountingService->accountingActor(),
                    'reopened_at' => $connection->raw('NOW()'),
                ]);
            if (! $q) {
                throw new \DomainException('الفترة غير موجودة أو مفتوحة بالفعل.');
            }
            $this->adminToolsService->adminAudit('accounting_period', (string) $id,
                'إعادة فتح فترة محاسبية');
            $this->siteContextService->flash('تم فتح الفترة المحاسبية.');
            
    }
    public function reverseEntry(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->reverseAccountingEntry($connection)
        );
    }

    private function reverseAccountingEntry(ConnectionInterface $connection): void
    {
            $original = (int) ($this->request->post('entry_id') ?? 0);
            $date = (string) ($this->request->post('reversal_date') ?? '');
            $reason = trim((string) ($this->request->post('reason') ?? ''));
            if (! $this->siteContextService->validDate($date) || mb_strlen($reason) < 3
                || mb_strlen($reason) > 250) {
                throw new \DomainException('أدخل تاريخًا وسببًا صحيحًا للعكس.');
            }
            $this->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_entries')
                ->where('id', $original)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $source = $q->first(null, false);
            if (! $source) {
                throw new \DomainException('القيد الأصلي غير موجود.');
            }

            $q = $connection->table('accounting_entry_reversals')
                ->selectRaw('1')
                ->where('original_entry_id', $original)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('سبق عكس هذا القيد.');
            }
            if (in_array(
                $source['source_type'],
                [
                    'invoice_sale',
                    'invoice_purchase',
                    'invoice_credit',
                    'invoice_debit',
                    'settlement',
                ],
                true
            )) {
                throw new \DomainException(
                    ('هذا القيد مرتبط بدفتر فواتير فرعي؛ استخدم تسوية أو إشعار '
                        .'دائن/مدين حتى لا ')
                        .'يختل رصيد العميل أو المورد.'
                );
            }

            $q = $connection->table('accounting_lines')
                ->select('account_id', 'debit', 'credit', 'cost_center_id', 'foreign_debit',
                    'foreign_credit', 'line_description')
                ->where('entry_id', $original)
                ->orderByRaw('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $lines = $q->all();
            if (count($lines) < 2) {
                throw new \DomainException('لا يمكن عكس قيد بلا سطور مكتملة.');
            }
            $desc = 'عكس القيد #'.$original.' · '.$reason;
            $new = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => $desc,
                    'source_type' => 'reversal',
                    'source_id' => (string) $original,
                    'supplier' => $source['supplier'],
                    'created_by' => $this->adminAccountingService->accountingActor(),
                    'currency_code' => $source['currency_code'],
                    'exchange_rate' => $source['exchange_rate'],
                ]);

            foreach ($lines as $l) {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $new,
                        'account_id' => $l['account_id'],
                        'debit' => $l['credit'],
                        'credit' => $l['debit'],
                        'cost_center_id' => $l['cost_center_id'],
                        'foreign_debit' => $l['foreign_credit'],
                        'foreign_credit' => $l['foreign_debit'],
                        'line_description' => $l['line_description'],
                    ]);
            }
            $connection->table('accounting_bank_statement_lines')
                ->whereRaw('matched_line_id IN (SELECT id FROM accounting_lines WHERE entry_id=?)',
                    [$original])
                ->update([
                    'matched_line_id' => null,
                    'matched_by' => null,
                    'matched_at' => null,
                ]);
            if ($this->adminBankReconciliationService->accountingBankRecSchemaReady($connection)) {
                $connection->table('accounting_bank_reconciliations as r')
                    ->join('accounting_bank_statement_lines as s', 's.reconciliation_id', '=', 'r.id')
                    ->join('accounting_bank_reconciliation_matches as m', 'm.bank_statement_line_id', '=',
                        's.id')
                    ->join('accounting_lines as l', 'l.id', '=', 'm.accounting_line_id')
                    ->where('l.entry_id', $original)
                    ->update(['r.reconciliation_status' => 'draft', 'r.completed_by' => null,
                        'r.completed_at' => null]);
                $connection->table('accounting_bank_reconciliation_matches as m')
                    ->join('accounting_lines as l', 'l.id', '=', 'm.accounting_line_id')
                    ->where('l.entry_id', $original)
                    ->delete();
            }
            $connection->table('accounting_entry_reversals')
                ->insert([
                    'original_entry_id' => $original,
                    'reversal_entry_id' => $new,
                    'reversal_reason' => $reason,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit('accounting_entry', (string) $original, 'عكس القيد إلى #'.
                $new);
            $connection->commit();
            $this->siteContextService->flash(
                'تم إنشاء قيد عكسي رقم #'.$new
                    .' مع حفظ القيد الأصلي.'
            );
            
    }
    public function settlement(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->postInvoiceSettlement($connection)
        );
    }

    private function postSupplierInvoicePayment(
        ConnectionInterface $connection,
        array $invoice,
        string $date,
        float $amount,
        int $cashAccountId,
        string $paymentMethod,
        string $reference,
    ): void {
        if ($invoice['invoice_type'] !== 'sales' || (float) ($invoice['supplier_payable_total'] ?? 0) <= 0) {
            throw new \DomainException('الفاتورة لا تحتوي على مستحقات مورد قابلة للصرف.');
        }
        $liabilityLine = $connection->table('accounting_invoice_lines as l')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->select('a.id')
            ->where('l.invoice_id', $invoice['id'])
            ->where('a.account_type', 'liability')
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->orderBy('l.line_number')
            ->first();
        if (! $liabilityLine) {
            throw new \DomainException('لم يُعثر على حساب المورد في قيد الفاتورة.');
        }
        $cashValid = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->where('a.id', $cashAccountId)
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->where('a.account_type', 'asset')
            ->whereRaw("a.code LIKE '11%'")
            ->exists();
        if (! $cashValid) {
            throw new \DomainException('اختر حساب البنك أو البطاقة البنكية التفصيلي الصحيح.');
        }
        $alreadyPaid = (float) $connection->table('accounting_supplier_payments')
            ->where('invoice_id', $invoice['id'])->sum('amount');
        $remaining = round((float) $invoice['supplier_payable_total'] - $alreadyPaid, 2);
        if ($amount <= 0 || $amount > $remaining + 0.001) {
            throw new \DomainException('مبلغ الصرف يتجاوز المتبقي للمورد عن هذه الفاتورة.');
        }

        $supplier = trim((string) ($invoice['supplier_name'] ?? '')) ?: (string) $invoice['counterparty_name'];
        $description = 'سداد مستحق المورد '.$supplier.' عن فاتورة الحجز '.$invoice['invoice_number'];
        $descriptionEn = 'Supplier payment to '.$supplier.' for booking invoice '.$invoice['invoice_number'];
        $entryId = (int) $connection->table('accounting_entries')->insertGetId([
            'entry_date' => $date,
            'description' => $description,
            'description_en' => $descriptionEn,
            'source_type' => 'settlement',
            'source_id' => 'supplier-inv-'.$invoice['id'].'-'.bin2hex(random_bytes(6)),
            'supplier' => $supplier,
            'created_by' => $this->adminAccountingService->accountingActor(),
        ]);
        $value = number_format($amount, 2, '.', '');
        $connection->table('accounting_lines')->insert([
            [
                'entry_id' => $entryId,
                'account_id' => $liabilityLine->id,
                'debit' => $value,
                'credit' => '0.00',
                'line_description' => $description,
                'line_description_en' => $descriptionEn,
            ],
            [
                'entry_id' => $entryId,
                'account_id' => $cashAccountId,
                'debit' => '0.00',
                'credit' => $value,
                'line_description' => $description,
                'line_description_en' => $descriptionEn,
            ],
        ]);
        $voucherId = AccountingVoucherRegistry::record($connection, [
            'voucher_type' => 'payment',
            'voucher_date' => $date,
            'party_name' => $supplier,
            'description' => $description,
            'description_en' => $descriptionEn,
            'amount' => $amount,
            'currency_code' => 'SAR',
            'payment_method' => $paymentMethod,
            'cash_account_id' => $cashAccountId,
            'invoice_id' => (int) $invoice['id'],
            'entry_id' => $entryId,
            'external_reference' => $reference ?: $invoice['invoice_number'],
            'source_kind' => 'settlement',
            'created_by' => $this->adminAccountingService->accountingActor(),
        ]);
        $connection->table('accounting_supplier_payments')->insert([
            'invoice_id' => $invoice['id'],
            'payment_date' => $date,
            'amount' => $value,
            'cash_account_id' => $cashAccountId,
            'entry_id' => $entryId,
            'voucher_id' => $voucherId,
            'payment_method' => $paymentMethod,
            'reference' => $reference ?: null,
            'created_by' => $this->adminAccountingService->accountingActor(),
        ]);
        $this->accountingAttachmentService->storeFromRequest($connection, $this->request, [
            'entry_id' => $entryId,
            'invoice_id' => (int) $invoice['id'],
            'voucher_id' => $voucherId,
        ]);
        $this->adminToolsService->adminAudit('accounting_invoice', (string) $invoice['id'],
            'سداد حصة المورد '.$supplier.' بمبلغ '.$value);
        $connection->commit();
        $this->siteContextService->flash('تم تسجيل سداد المورد وإنشاء سند الصرف والقيد المرتبطين.');
    }

    private function postInvoiceSettlement(ConnectionInterface $connection): void
    {
            $invoiceId = (int) ($this->request->post('invoice_id') ?? 0);
            $date = (string) ($this->request->post('settlement_date') ?? '');
            $amount = filter_var($this->request->post('amount') ?? null, FILTER_VALIDATE_FLOAT);
            $gatewayFee = filter_var($this->request->post('gateway_fee') ?? 0, FILTER_VALIDATE_FLOAT);
            $cash = (int) ($this->request->post('cash_account_id') ?? 0);
            $reference = trim((string) ($this->request->post('reference') ?? ''));
            $mode = (string) ($this->request->post('settlement_mode') ?? '');
            $paymentMethod = (string) ($this->request->post('payment_method') ?? 'unspecified');
            $validPaymentMethods = ['cash', 'bank_transfer', 'cheque', 'card', 'electronic', 'other'];
            if (! $this->siteContextService->validDate($date) || $amount === false
                || $amount <= 0
                || $amount > 999999999
                || $gatewayFee === false
                || $gatewayFee < 0
                || $gatewayFee > $amount
                || $gatewayFee > 0 && $mode !== 'receipt'
                || mb_strlen($reference) > 100
                || in_array($mode, ['receipt', 'payment', 'supplier_payment'], true)
                    && ! in_array($paymentMethod, $validPaymentMethods, true)) {
                throw new \DomainException('راجع تاريخ ومبلغ وعمولة بوابة الدفع ومرجع التسوية.');
            }
            $this->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_invoices')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $invoice = $q->first(null, false);
            if (! $invoice) {
                throw new \DomainException('الفاتورة غير موجودة.');
            }
            if ($mode === 'supplier_payment') {
                $this->postSupplierInvoicePayment($connection, $invoice, $date, (float) $amount, $cash,
                    $paymentMethod, $reference);
                return;
            }
            $balance = $this->accountingInvoiceBalance($connection, $invoiceId);
            $sales = $invoice['invoice_type'] === 'sales';
            $refund = in_array($mode, ['refund', 'supplier_refund'], true);
            if ($refund) {
                if ($sales && $mode !== 'refund' || ! $sales && $mode !== 'supplier_refund'
                    || $balance >= 0
                    || $amount > abs($balance) + 0.001) {
                    throw new \DomainException(
                        ('مبلغ الاسترداد أكبر من رصيد الإشعار الدائن المستحق أو نوعه لا '
                            .'يطابق الفاتورة.')
                    );
                }
            } elseif ($sales && $mode !== 'receipt' || ! $sales && $mode !== 'payment'
                || $balance <= 0
                || $amount > $balance + 0.001) {
                throw new \DomainException('مبلغ التسوية أكبر من الرصيد المستحق أو نوعها لا يطابق الفاتورة.');
            }

            $q = $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                ->select('a.id', 'a.code')
                ->where('a.id', $cash)
                ->where('a.active', 1)
                ->where('h.is_group', 0)
                ->where('a.account_type', 'asset')
                ->whereRaw('a.code LIKE \'11%\'')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! $q->first(null, false)) {
                throw new \DomainException('اختر حساب صندوق أو بنك تفصيليًا ونشطًا.');
            }
            $counter = $this->adminInvoicingService->accountingInvoiceLeaf($connection, $sales ? '1200' :
                '2200',
                $sales ? '12%' : '22%');
            $desc = ($mode === 'receipt' ? 'تحصيل فاتورة ' : ($mode === 'payment' ? 'سداد فاتورة ' :
                'استرداد فاتورة '))
                .$invoice['invoice_number'];
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => $desc,
                    'source_type' => 'settlement',
                    'source_id' => 'inv-'.$invoiceId.'-'.bin2hex(random_bytes(6)),
                    'supplier' => $invoice['counterparty_name'],
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $value = number_format((float) $amount, 2, '.', '');
            $feeValue = number_format((float) $gatewayFee, 2, '.', '');
            if ($sales && $refund) {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $counter,
                            'debit' => $value,
                            'credit' => '0.00',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => '0.00',
                            'credit' => $value,
                        ],
                    ]);
            } elseif ($sales && $gatewayFee > 0) {
                $feeAccount = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '5300',
                    '53%');
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => number_format((float) $amount - (float) $gatewayFee, 2, '.', ''),
                            'credit' => '0.00',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $counter,
                            'debit' => '0.00',
                            'credit' => $value,
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $feeAccount,
                            'debit' => $feeValue,
                            'credit' => '0.00',
                        ],
                    ]);
            } elseif ($sales) {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => $value,
                            'credit' => '0.00',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $counter,
                            'debit' => '0.00',
                            'credit' => $value,
                        ],
                    ]);
            } elseif ($refund) {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => $value,
                            'credit' => '0.00',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $counter,
                            'debit' => '0.00',
                            'credit' => $value,
                        ],
                    ]);
            } else {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $counter,
                            'debit' => $value,
                            'credit' => '0.00',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => '0.00',
                            'credit' => $value,
                        ],
                    ]);
            }
            if (in_array($mode, ['receipt', 'payment'], true)) {
                $desc = AccountingVoucherRegistry::invoiceSettlementDescription(
                    $invoice,
                    $mode,
                    (float) $amount,
                    $paymentMethod,
                    $reference ?: ($invoice['invoice_number'] ?? null),
                );
                $descEn = AccountingVoucherRegistry::invoiceSettlementDescription(
                    $invoice,
                    $mode,
                    (float) $amount,
                    $paymentMethod,
                    $reference ?: ($invoice['invoice_number'] ?? null),
                    'en',
                );
                $connection->table('accounting_entries')->where('id', $entry)->update([
                    'description' => $desc, 'description_en' => $descEn,
                ]);
                $connection->table('accounting_lines')->where('entry_id', $entry)->update([
                    'line_description' => $desc, 'line_description_en' => $descEn,
                ]);
            }
            $connection->table('accounting_invoice_settlements')
                ->insert([
                    'invoice_id' => $invoiceId,
                    'settlement_kind' => $mode,
                    'settlement_date' => $date,
                    'amount' => number_format((float) $amount, 2, '.', ''),
                    'cash_account_id' => $cash,
                    'entry_id' => $entry,
                    'reference' => $reference ?: null,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            if (in_array($mode, ['receipt', 'payment'], true)) {
                $voucherId = AccountingVoucherRegistry::record($connection, [
                    'voucher_type' => $mode,
                    'voucher_date' => $date,
                    'party_name' => $invoice['counterparty_name'],
                    'description' => $desc,
                    'description_en' => $descEn,
                    'amount' => $amount,
                    'currency_code' => 'SAR',
                    'payment_method' => $paymentMethod,
                    'cash_account_id' => $cash,
                    'invoice_id' => $invoiceId,
                    'entry_id' => $entry,
                    'external_reference' => $reference,
                    'source_kind' => 'settlement',
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            } else {
                $voucherId = null;
            }
            $this->adminToolsService->adminAudit(
                'accounting_invoice',
                (string) $invoiceId,
                ($refund ? 'استرداد فاتورة بمبلغ ' : 'تسوية فاتورة بمبلغ ')
                    .$value
            );
            $this->accountingAttachmentService->storeFromRequest($connection, $this->request, [
                'entry_id' => $entry,
                'voucher_id' => $voucherId,
                'invoice_id' => $invoiceId,
            ]);
            if ($mode === 'receipt' && $sales && $invoice['booking_id']
                && (float) $amount >= $balance - 0.01) {
                $bookingId = (int) $invoice['booking_id'];
                $booking = $connection->table('bookings')->where('id', $bookingId)->first();
                if ($booking && $booking->status === 'company_credit') {
                    $connection->table('bookings')->where('id', $bookingId)->update(['status' => 'paid']);
                    $connection->table('payments')->upsert([
                        'booking_id' => $bookingId,
                        'amount' => $invoice['grand_total'],
                        'status' => 'paid',
                        'paid_at' => $date.' 12:00:00',
                    ], ['booking_id'], ['amount', 'status', 'paid_at']);
                    $this->bookingLifecycleService->bookingPaidExtras($bookingId);
                }
            }
            $connection->commit();
            $this->siteContextService->flash(
                $refund ? 'تم تسجيل الاسترداد وترحيل قيده.' : 'تم تسجيل التسوية وترحيل قيدها.'
            );
            
    }
    public function adjustment(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->postAdjustment($connection)
        );
    }

    private function postAdjustment(ConnectionInterface $connection): void
    {
            $invoiceId = (int) ($this->request->post('invoice_id') ?? 0);
            $date = (string) ($this->request->post('adjustment_date') ?? '');
            $kind = (string) ($this->request->post('adjustment_type') ?? 'credit');
            $net = filter_var($this->request->post('net_amount') ?? null, FILTER_VALIDATE_FLOAT);
            $vat = filter_var($this->request->post('vat_amount') ?? null, FILTER_VALIDATE_FLOAT);
            $reason = trim((string) ($this->request->post('reason') ?? ''));
            if (! $this->siteContextService->validDate($date)
                || ! in_array($kind, ['credit', 'debit'], true)
                || $net === false
                || $vat === false
                || $net < 0
                || $vat < 0
                || $net + $vat <= 0
                || $net > 999999999
                || $vat > 999999999
                || mb_strlen($reason) < 3
                || mb_strlen($reason) > 250) {
                throw new \DomainException('أدخل نوع إشعار وتاريخًا وسببًا ومبالغ موجبة صحيحة.');
            }
            $this->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_invoices')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $invoice = $q->first(null, false);
            if (! $invoice) {
                throw new \DomainException('الفاتورة غير موجودة.');
            }
            $total = round($net + $vat, 2);
            if ($kind === 'credit') {

                $q = $connection->table('accounting_invoices')
                    ->selectRaw('grand_total+COALESCE((SELECT SUM(CASE WHEN adjustment_type=\'debit\' '
                    .'THEN total_amount ELSE -total_amount END) FROM '
                    .'accounting_invoice_adjustments WHERE invoice_id=?),0)', [$invoiceId])
                    ->where('id', $invoiceId)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $creditable = (float) (array_values($q->first(null, []))[0] ?? false);
                if ($total > $creditable + 0.001) {
                    throw new \DomainException(
                        'إجمالي الإشعارات الدائنة سيتجاوز قيمة الفاتورة بعد إشعاراتها المدينة.'
                    );
                }
            }
            $sales = $invoice['invoice_type'] === 'sales';
            $ar = $this->adminInvoicingService->accountingInvoiceLeaf($connection, $sales ? '1200' : '2200',
                $sales
                ? '12%' : '22%');
            $vatAccount = $this->adminInvoicingService->accountingInvoiceLeaf($connection, $sales ? '2100' :
                '1300', $sales ? '21%' : '13%');

            $q = $connection->table('accounting_invoice_lines')
                ->select('account_id', 'net_amount')
                ->where('invoice_id', $invoiceId)
                ->orderByRaw('line_number')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $base = $q->all();
            if (! $base) {
                throw new \DomainException('لا توجد بنود أصلية لتوزيع الإشعار عليها.');
            }
            $baseNet = array_sum(array_map(fn ($r) => (float) $r['net_amount'], $base));
            if ($net > 0 && $baseNet <= 0) {
                throw new \DomainException('تعذر توزيع صافي الإشعار على بنود الفاتورة.');
            }
            $number = ($kind === 'credit' ? 'CN-' : 'DN-').date('Y', strtotime($date))
                .'-'
                .bin2hex(random_bytes(4));
            $description = ($kind === 'credit' ? 'إشعار دائن ' : 'إشعار مدين ')
                .$invoice['invoice_number']
                .' · '
                .$reason;
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => $description,
                    'source_type' => $kind === 'credit' ? 'invoice_credit' : 'invoice_debit',
                    'source_id' => $number,
                    'supplier' => $invoice['counterparty_name'],
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);

            $parts = $this->accountingAdjustmentParts($base, (float) $net);
            if ($sales) {
                if ($kind === 'credit') {
                    foreach ($parts as [$accountId, $part]) {
                        if ($part > 0) {
                            $ins = $connection->table('accounting_lines')
                                ->insert([
                                    'entry_id' => $entry,
                                    'account_id' => $accountId,
                                    'debit' => number_format($part, 2, '.', ''),
                                    'credit' => '0.00',
                                ]);
                        }
                    }
                    if ($vat > 0) {
                        $ins = $connection->table('accounting_lines')
                            ->insert([
                                'entry_id' => $entry,
                                'account_id' => $vatAccount,
                                'debit' => number_format((float) $vat, 2, '.', ''),
                                'credit' => '0.00',
                            ]);
                    }
                    $ins = $connection->table('accounting_lines')
                        ->insert([
                            'entry_id' => $entry,
                            'account_id' => $ar,
                            'debit' => '0.00',
                            'credit' => number_format($total, 2, '.', ''),
                        ]);
                } else {
                    $ins = $connection->table('accounting_lines')
                        ->insert([
                            'entry_id' => $entry,
                            'account_id' => $ar,
                            'debit' => number_format($total, 2, '.', ''),
                            'credit' => '0.00',
                        ]);
                    foreach ($parts as [$accountId, $part]) {
                        if ($part > 0) {
                            $ins = $connection->table('accounting_lines')
                                ->insert([
                                    'entry_id' => $entry,
                                    'account_id' => $accountId,
                                    'debit' => '0.00',
                                    'credit' => number_format($part, 2, '.', ''),
                                ]);
                        }
                    }
                    if ($vat > 0) {
                        $ins = $connection->table('accounting_lines')
                            ->insert([
                                'entry_id' => $entry,
                                'account_id' => $vatAccount,
                                'debit' => '0.00',
                                'credit' => number_format((float) $vat, 2, '.', ''),
                            ]);
                    }
                }
            } elseif ($kind === 'credit') {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $ar,
                        'debit' => number_format($total, 2, '.', ''),
                        'credit' => '0.00',
                    ]);
                foreach ($parts as [$accountId, $part]) {
                    if ($part > 0) {
                        $ins = $connection->table('accounting_lines')
                            ->insert([
                                'entry_id' => $entry,
                                'account_id' => $accountId,
                                'debit' => '0.00',
                                'credit' => number_format($part, 2, '.', ''),
                            ]);
                    }
                }
                if ($vat > 0) {
                    $ins = $connection->table('accounting_lines')
                        ->insert([
                            'entry_id' => $entry,
                            'account_id' => $vatAccount,
                            'debit' => '0.00',
                            'credit' => number_format((float) $vat, 2, '.', ''),
                        ]);
                }
            } else {
                foreach ($parts as [$accountId, $part]) {
                    if ($part > 0) {
                        $ins = $connection->table('accounting_lines')
                            ->insert([
                                'entry_id' => $entry,
                                'account_id' => $accountId,
                                'debit' => number_format($part, 2, '.', ''),
                                'credit' => '0.00',
                            ]);
                    }
                }
                if ($vat > 0) {
                    $ins = $connection->table('accounting_lines')
                        ->insert([
                            'entry_id' => $entry,
                            'account_id' => $vatAccount,
                            'debit' => number_format((float) $vat, 2, '.', ''),
                            'credit' => '0.00',
                        ]);
                }
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $ar,
                        'debit' => '0.00',
                        'credit' => number_format($total, 2, '.', ''),
                    ]);
            }
            $connection->table('accounting_invoice_adjustments')
                ->insert([
                    'invoice_id' => $invoiceId,
                    'adjustment_number' => $number,
                    'adjustment_type' => $kind,
                    'adjustment_date' => $date,
                    'reason' => $reason,
                    'net_amount' => number_format((float) $net, 2, '.', ''),
                    'vat_amount' => number_format((float) $vat, 2, '.', ''),
                    'total_amount' => number_format($total, 2, '.', ''),
                    'entry_id' => $entry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit(
                'accounting_invoice',
                (string) $invoiceId,
                'تسجيل '.$number.' للفاتورة'
            );
            $connection->commit();
            $this->siteContextService->flash('تم تسجيل الإشعار '.$number.' وترحيل قيده.');
            
    }
    public function bankLine(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->saveBankLine($connection)
        );
    }

    private function saveBankLine(ConnectionInterface $connection): void
    {
            $account = (int) ($this->request->post('account_id') ?? 0);
            $date = (string) ($this->request->post('statement_date') ?? '');
            $desc = trim((string) ($this->request->post('description') ?? ''));
            $ref = trim((string) ($this->request->post('reference') ?? ''));
            $amount = filter_var($this->request->post('signed_amount') ?? null, FILTER_VALIDATE_FLOAT);
            if (! $this->siteContextService->validDate($date) || mb_strlen($desc) < 2
                || mb_strlen($desc) > 250
                || mb_strlen($ref) > 100
                || $amount === false
                || abs($amount) < 0.01
                || abs($amount) > 999999999) {
                throw new \DomainException('راجع بيانات حركة كشف البنك.');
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
                throw new \DomainException('اختر حساب بنك أو صندوق تفصيليًا.');
            }
            $statementLineId = (int) $connection->table('accounting_bank_statement_lines')
                ->insertGetId([
                    'account_id' => $account,
                    'statement_date' => $date,
                    'description' => $desc,
                    'reference' => $ref ?: null,
                    'signed_amount' => number_format((float) $amount, 2, '.', ''),
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit(
                'accounting_bank',
                (string) $statementLineId,
                'إضافة حركة كشف بنك'
            );
            $this->siteContextService->flash('تمت إضافة حركة كشف البنك.');
            
    }
    public function bankMatch(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->matchBankEntry($connection)
        );
    }

    private function matchBankEntry(ConnectionInterface $connection): void
    {
            $statement = (int) ($this->request->post('statement_id') ?? 0);
            $line = (int) ($this->request->post('line_id') ?? 0);
            $connection->beginTransaction();

            $q = $connection->table('accounting_bank_statement_lines')
                ->where('id', $statement)
                ->whereRaw('matched_line_id IS NULL')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $st = $q->first(null, false);
            if (! $st) {
                throw new \DomainException('حركة الكشف غير موجودة أو تمت مطابقتها.');
            }

            $q = $connection->table('accounting_lines as l')
                ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
                ->selectRaw('l.*,e.entry_date')
                ->where('l.id', $line)
                ->where('l.account_id', $st['account_id'])
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $book = $q->first(null, false);
            if (! $book) {
                throw new \DomainException('اختر حركة دفتر على نفس حساب البنك.');
            }
            $signed = round((float) $book['debit'] - (float) $book['credit'], 2);
            if (abs($signed - (float) $st['signed_amount']) > 0.005
                || $book['entry_date'] != $st['statement_date']) {
                throw new \DomainException(
                    'المبلغ أو التاريخ مختلف. أدخل القيد الصحيح أو راجع بيانات كشف البنك.'
                );
            }

            $q = $connection->table('accounting_bank_statement_lines')
                ->where('id', $statement)
                ->whereRaw('matched_line_id IS NULL')
                ->update([
                    'matched_line_id' => $line,
                    'matched_by' => $this->adminAccountingService->accountingActor(),
                    'matched_at' => $connection->raw('NOW()'),
                ]);
            if (! $q) {
                throw new \DomainException('تمت مطابقة الحركة بواسطة مستخدم آخر.');
            }
            $this->adminToolsService->adminAudit('accounting_bank', (string) $statement,
                'مطابقة حركة كشف مع سطر قيد');
            $connection->commit();
            $this->siteContextService->flash('تمت مطابقة الحركة البنكية.');
            
    }
    public function costCenter(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->createCostCenter($connection)
        );
    }

    private function createCostCenter(ConnectionInterface $connection): void
    {
            $code = strtoupper(trim((string) ($this->request->post('code') ?? '')));
            $name = trim((string) ($this->request->post('name_ar') ?? ''));
            if (! preg_match('/^[A-Z0-9_-]{2,20}$/', $code) || mb_strlen($name) < 2
                || mb_strlen($name) > 120) {
                throw new \DomainException('رمز مركز التكلفة من 2 إلى 20 حرفًا، والاسم من حرفين إلى 120.');
            }

            $q = $connection->table('accounting_cost_centers')
                ->insert([
                    'code' => $code,
                    'name_ar' => $name,
                    'name_en' => $this->translations->forWrite(
                        $name, $this->request->post('name_en'),
                    ),
                ]);
            $this->adminToolsService->adminAudit('accounting_cost_center', $code, 'إضافة مركز تكلفة');
            $this->siteContextService->flash('تمت إضافة مركز التكلفة.');
            
    }
    public function currency(): never
    {
        $this->runControlsAction(fn (ConnectionInterface $connection) =>
            $this->saveCurrency($connection)
        );
    }

    private function saveCurrency(ConnectionInterface $connection): void
    {
            $code = strtoupper(trim((string) ($this->request->post('currency_code') ?? '')));
            $name = trim((string) ($this->request->post('name_ar') ?? ''));
            if (! preg_match('/^[A-Z]{3}$/', $code) || mb_strlen($name) < 2
                || mb_strlen($name) > 80) {
                throw new \DomainException('رمز العملة يجب أن يكون 3 أحرف واسمها واضحًا.');
            }

            $previous = $connection->table('accounting_currencies')->where('currency_code', $code)->first();
            $q = $connection->table('accounting_currencies')
                ->upsert([
                    'currency_code' => $code,
                    'name_ar' => $name,
                    'name_en' => $this->translations->forWrite(
                        $name, $this->request->post('name_en'),
                        $previous->name_ar ?? null, $previous->name_en ?? null,
                    ),
                ], ['currency_code'], [
                    'name_ar',
                    'name_en',
                    'active' => 1,
                ]);
            $this->adminToolsService->adminAudit('accounting_currency', $code, 'إضافة أو تفعيل عملة');
            $this->siteContextService->flash('تم حفظ العملة.');
            
    }
    private function runControlsAction(callable $operation): never
    {
        $connection = $this->connection;
        try {
            $operation($connection);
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
        $view = (string) ($this->request->post('return_view') ?? 'controls');
        if (! in_array($view, ['controls', 'invoices', 'bank', 'tax', 'dimensions'], true)) {
            $view = 'controls';
        }
        $this->travelBookingService->redirect('/admin/accounting?view='.$view);
    }

    public function accountingControlsRender(
        ConnectionInterface $connection,
        string $view,
        string $from,
        string $to,
    ): array {
        $panels = [];
        if ($view === 'dimensions') {
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.checkout-grid',
                ['siteContextService' => $this->siteContextService]
            );
            foreach ($connection->table('accounting_cost_centers')
                ->orderByRaw('code')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $c) {
                $panels[] = $this->views->make(
                    'admin.accounting-controls.accounting-controls-render.tr',
                    ['c' => $c ?? null]
                );
            }
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.box',
                ['siteContextService' => $this->siteContextService]
            );
            foreach ($connection->table('accounting_currencies')
                ->where('active', 1)
                ->orderByRaw('currency_code')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $c) {
                $panels[] = $this->views->make(
                    'admin.accounting-controls.accounting-controls-render.tr-2',
                    ['c' => $c ?? null]
                );
            }
            $panels[] = $this->views->make('admin.accounting-controls.accounting-controls-render.content');

            $report = $connection->query()
                ->fromRaw('accounting_cost_centers c LEFT JOIN accounting_lines l ON '
.('l.cost_center_id=c.id LEFT JOIN accounting_entries e ON '
    .'e.id=l.entry_id ')
.'AND e.entry_date BETWEEN ? AND ?', [$from, $to])
                ->selectRaw('c.code,c.name_ar,COALESCE(SUM(CASE WHEN e.id IS NULL THEN 0 ELSE '
                .('l.debit END),0) debit,COALESCE(SUM(CASE WHEN e.id IS NULL '
                    .'THEN 0 ELSE ')
                .'l.credit END),0) credit')
                ->groupByRaw('c.id')
                ->orderByRaw('c.code')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-2'] = ['from' => $from ?? null, 'to' => $to ?? null];
            foreach ($report as $r) {
                $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
                $responseData['r-rows1'][$rViewIndex1]['tr-3'] = [
                    'r' => $r ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['content-2'] = true;
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.panel-6',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }
        if ($view === 'controls') {
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.checkout-grid-2',
                ['siteContextService' => $this->siteContextService]
            );
            foreach ($connection->table('accounting_periods')
                ->orderByRaw('period_start DESC')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $p) {
                $panels[] = $this->views->make(
                    'admin.accounting-controls.accounting-controls-render.btn',
                    ['p' => $p ?? null, 'siteContextService' => $this->siteContextService]
                );
            }
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.box-3',
                ['siteContextService' => $this->siteContextService]
            );

            return $panels;
        }
        if ($view === 'invoices') {
            $q = $connection->table('accounting_invoices as i')
                ->selectRaw('i.*,COALESCE((SELECT SUM(CASE WHEN a.adjustment_type=\'debit\' THEN '
                .'a.total_amount ELSE -a.total_amount END) FROM '
                .'accounting_invoice_adjustments a WHERE a.invoice_id=i.id),0) '
                .'adjustment_total,COALESCE((SELECT SUM(CASE WHEN s.settlement_kind IN '
                .('(\'refund\',\'supplier_refund\') THEN -s.amount ELSE s.amount '
                    .'END) FROM ')
                .'accounting_invoice_settlements s WHERE s.invoice_id=i.id),0) settled')
                ->orderByRaw('i.id DESC')
                ->limit(200)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-4'] = true;
            foreach ($q as $i) {
                $balance = round(
                    (float) $i['grand_total'] + (float) $i['adjustment_total'] - (float) $i['settled'],
                    2
                );
                $days = (int) (new \DateTimeImmutable((string) $i['due_date']))->diff(new \DateTimeImmutable('today'))->format('%r%a');
                $aging = $balance < 0 ? 'له رصيد مسترد' : ($balance === 0.0 ? 'مسدد' : ($days < 0 ?
                    'غير مستحق · يتبقى '.abs($days).' يومًا' : ($days <= 30 ? 'متأخر 1–30 يومًا' : ($days <=
                    60 ? 'متأخر 31–60 يومًا' : ($days <= 90 ? 'متأخر 61–90 يومًا' :
                    'متأخر أكثر من 90 يومًا')))));
                $settleAction = $balance < 0
                    ? $this->accountingMiniRefundForm((int) $i['id'], $i['invoice_type'])
                    : $this->accountingMiniSettlementForm((int) $i['id'], $i['invoice_type']);
                $responseData['i-rows1'][] = [
                    'siteContextService' => $this->siteContextService,
                    'i' => $i ?? null,
                    'travelBookingService' => $this->travelBookingService,
                    'balance' => $balance ?? null,
                    'aging' => $aging ?? null,
                    'settleAction' => $settleAction ?? null,
                    'accountingMiniAdjustmentForm' => $this->accountingMiniAdjustmentForm(...),
                ];
            }
            $responseData['muted'] = true;
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.panel-10',
                ['sections' => $responseData ?? []],
            );
            $customerRows = $connection->table('accounting_entries as e')
                ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                ->selectRaw('COALESCE(NULLIF(e.supplier,\'\'),\'غير محدد\') customer,a.code '
                .'account_code,a.name_ar account_name,SUM(l.debit-l.credit) balance')
                ->where('a.account_type', 'asset')
                ->whereRaw('a.code LIKE \'12%\'')
                ->groupByRaw('e.supplier,a.id')
                ->havingRaw('ABS(SUM(l.debit-l.credit))>0.005')
                ->orderByRaw('customer,a.code')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-5'] = true;
            foreach ($customerRows as $c) {
                $responseData['c-rows1'][] = [
                    'c' => $c ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['tr-6'] = ['customerRows' => $customerRows ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.panel-11',
                ['sections' => $responseData ?? []],
            );
            $vendorRows = $connection->table('accounting_entries as e')
                ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                ->selectRaw('COALESCE(NULLIF(e.supplier,\'\'),\'غير محدد\') supplier,a.code '
                .'account_code,a.name_ar account_name,SUM(l.credit-l.debit) balance')
                ->where('a.account_type', 'liability')
                ->whereRaw('a.code LIKE \'22%\'')
                ->groupByRaw('e.supplier,a.id')
                ->havingRaw('ABS(SUM(l.credit-l.debit))>0.005')
                ->orderByRaw('supplier,a.code')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-6'] = true;
            foreach ($vendorRows as $v) {
                $responseData['v-rows1'][] = [
                    'v' => $v ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['tr-8'] = ['vendorRows' => $vendorRows ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.panel-12',
                ['sections' => $responseData ?? []],
            );
            $adjustments = $connection->table('accounting_invoice_adjustments as a')
                ->join('accounting_invoices as i', 'i.id', '=', 'a.invoice_id')
                ->select('a.id', 'a.adjustment_number', 'a.adjustment_type', 'a.adjustment_date',
                    'a.total_amount', 'i.invoice_number', 'i.counterparty_name')
                ->orderByRaw('a.id DESC')
                ->limit(200)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-7'] = true;
            foreach ($adjustments as $a) {
                $responseData['a-rows1'][] = [
                    'a' => $a ?? null,
                    'travelBookingService' => $this->travelBookingService,
                    'siteContextService' => $this->siteContextService,
                ];
            }
            $responseData['tr-9'] = ['adjustments' => $adjustments ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.panel-13',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }
        if ($view === 'bank') {
            array_push($panels, ...$this->adminBankReconciliationService->accountingBankReconciliationRender($connection, $from, $to));

            return $panels;
        }
        if ($view === 'bank-legacy') {
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.box-8',
                [
                    'siteContextService' => $this->siteContextService,
                    'adminAccountingService' => $this->adminAccountingService,
                ]
            );
            $rows = $connection->table('accounting_bank_statement_lines as s')
                ->join('accounting_accounts as a', 'a.id', '=', 's.account_id')
                ->selectRaw('s.*,a.code account_code,a.name_ar account_name')
                ->orderByRaw('s.statement_date DESC,s.id DESC')
                ->limit(300)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $panels[] = $this->views->make('admin.accounting-controls.accounting-controls-render.box-9');
            foreach ($rows as $s) {
                $panels[] = $this->views->make(
                    'admin.accounting-controls.accounting-controls-render.tr-10',
                    [
                        's' => $s ?? null,
                        'travelBookingService' => $this->travelBookingService,
                    ]
                );
                if ($s['matched_line_id']) {
                    $panels[] = 'مطابق لسطر #'.(int) $s['matched_line_id'];
                } else {

                    $q = $connection->table('accounting_lines as l')
                        ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
                        ->select('l.id', 'e.entry_date', 'e.description', 'l.debit', 'l.credit')
                        ->where('l.account_id', $s['account_id'])
                        ->where('e.entry_date', $s['statement_date'])
                        ->whereRaw('ROUND(l.debit-l.credit,2)=?', [$s['signed_amount']])
                        ->whereRaw('NOT EXISTS(SELECT 1 FROM accounting_bank_statement_lines x WHERE '
                        .'x.matched_line_id=l.id)')
                        ->orderByRaw('l.id DESC')
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $matches = $q->all();
                    $responseData = [];
                    if (! $matches) {
                        $responseData['content'] = ['value' => 'غير مطابق'];
                    } else {
                        $responseData['form'] = ['siteContextService' => $this->siteContextService, 's' => $s ??
                            null];
                        foreach ($matches as $m) {
                            $responseData['m-rows1'][] = ['m' => $m ?? null];
                        }
                        $responseData['btn-2'] = true;
                    }
                    $panels[] = $this->views->make(
                        'admin.accounting-controls.accounting-controls-render.panel-18',
                        ['sections' => $responseData ?? []],
                    );
                }
                $panels[] = $this->views->make('admin.accounting-controls.accounting-controls-render.content-3');
            }
            $panels[] = $this->views->make('admin.accounting-controls.accounting-controls-render.content-2');

            return $panels;
        }
        if ($view === 'tax') {

            $q = $connection->table('accounting_invoices as i')
                ->join('accounting_invoice_lines as l', 'l.invoice_id', '=', 'i.id')
                ->selectRaw('i.invoice_type,l.tax_category,COALESCE(SUM(l.net_amount),0) '
                .'net,COALESCE(SUM(l.vat_amount),0) vat')
                ->whereRaw('i.issue_date BETWEEN ? AND ?', [$from, $to])
                ->groupByRaw('i.invoice_type,l.tax_category')
                ->orderByRaw('i.invoice_type,l.tax_category')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-10'] = ['from' => $from ?? null, 'to' => $to ?? null];
            $salesVat = 0.0;
            $purchaseVat = 0.0;
            foreach ($q as $r) {
                $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
                $net = (float) $r['net'];
                $vat = (float) $r['vat'];
                if ($r['invoice_type'] === 'sales') {
                    $salesVat += $vat;
                } else {
                    $purchaseVat += $vat;
                }
                $responseData['r-rows1'][$rViewIndex1]['tr-11'] = [
                    'r' => $r ?? null,
                    'travelBookingService' => $this->travelBookingService,
                    'net' => $net ?? null,
                    'vat' => $vat ?? null,
                ];
            }
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.panel-21',
                ['sections' => $responseData ?? []],
            );

            $q = $connection->table('accounting_entries as e')
                ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                ->selectRaw('COALESCE(SUM(CASE WHEN e.source_type IN '
                .'(\'invoice_credit\',\'invoice_debit\') AND a.code LIKE \'21%\' THEN '
                .('l.credit-l.debit ELSE 0 END),0) sales_adjustment,'
                    .'COALESCE(SUM(CASE WHEN ')
                .('e.source_type IN (\'invoice_credit\',\'invoice_debit\') AND '
                    .'a.code LIKE ')
                .'\'13%\' THEN l.debit-l.credit ELSE 0 END),0) purchase_adjustment')
                ->whereRaw('e.entry_date BETWEEN ? AND ?', [$from, $to])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $adjustments = $q->first(null, false);
            $salesVat += (float) $adjustments['sales_adjustment'];
            $purchaseVat += (float) $adjustments['purchase_adjustment'];
            $panels[] = $this->views->make(
                'admin.accounting-controls.accounting-controls-render.muted-2',
                [
                    'travelBookingService' => $this->travelBookingService,
                    'salesVat' => $salesVat ?? null,
                    'purchaseVat' => $purchaseVat ?? null,
                ]
            );

            return $panels;
        }

        return [];
    }

    public function accountingCostCenterOptions(): string
    {
        $viewData = [];
        $viewData['option'] = true;
        foreach ($this->connection->table('accounting_cost_centers')
            ->select('id', 'code', 'name_ar')
            ->where('active', 1)
            ->orderByRaw('code')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $c) {
            $viewData['c-rows1'][] = ['c' => $c ?? null];
        }

        return $this->views->make(
            'admin.accounting-controls.accounting-cost-center-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingCurrencyOptions(): string
    {
        $rows = $this->connection->table('accounting_currencies')
            ->select('currency_code', 'name_ar')
            ->where('active', 1)
            ->orderByRaw('(currency_code=\'SAR\') DESC,currency_code')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $viewData = [];
        foreach ($rows as $c) {
            $viewData['c-rows1'][] = ['c' => $c ?? null];
        }

        return $this->views->make(
            'admin.accounting-controls.accounting-currency-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    /** Internal controls for periods, reversals, invoice subledgers, bank matching and VAT reports. */
    public function accountingDateIsClosed(string $date): bool
    {

        $q = $this->connection->table('accounting_periods')
            ->selectRaw('1')
            ->whereRaw('period_state=\'closed\' AND ? BETWEEN period_start AND period_end', [$date])
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return (bool) (array_values($q->first(null, []))[0] ?? false);
    }

    public function accountingExport(): never
    {
        $this->adminToolsService->adminRequire('accounting');
        $connection = $this->connection;
        $view = (string) ($this->request->query('view') ?? 'overview');
        $from = trim((string) ($this->request->query('from') ?? ''));
        $to = trim((string) ($this->request->query('to') ?? ''));
        if ($view === 'journal') {
            $from = $this->siteContextService->validDate($from) ? $from : '';
            $to = $this->siteContextService->validDate($to) ? $to : '';
        } else {
            if (! $this->siteContextService->validDate($from)) {
                $from = date('Y-m-01');
            }
            if (! $this->siteContextService->validDate($to)) {
                $to = date('Y-m-d');
            }
        }
        $numeric = [];
        $totalsRow = false;
        if ($view === 'trial') {
            $headers = [
                'رمز الحساب',
                'اسم الحساب',
                'النوع',
                'افتتاحي مدين',
                'افتتاحي دائن',
                'حركة مدين',
                'حركة دائن',
                'ختامي مدين',
                'ختامي دائن',
            ];
            $rows = [];
            foreach ($this->adminAccountingService->accountingTrialBalanceRows($connection, $from, $to) as $row) {
                $opening = $this->adminAccountingService->accountingTrialBalanceSide((float) $row['opening_debit'], (float) $row['opening_credit']);
                $closing = $this->adminAccountingService->accountingTrialBalanceSide(
                    $opening[0] + (float) $row['period_debit'],
                    $opening[1] + (float) $row['period_credit']
                );
                $rows[] = [
                    $row['code'],
                    $row['name_ar'],
                    $this->adminAccountingService->accountingTypeLabel($row['account_type']),
                    $opening[0],
                    $opening[1],
                    (float) $row['period_debit'],
                    (float) $row['period_credit'],
                    $closing[0],
                    $closing[1],
                ];
            }
            $sums = array_fill(0, 6, 0.0);
            foreach ($rows as $row) {
                for ($i = 0; $i < 6; $i++) {
                    $sums[$i] += (float) $row[$i + 3];
                }
            }
            $rows[] = array_merge(['الإجمالي', '', ''], $sums);
            $numeric = range(3, 8);
            $totalsRow = true;
        } elseif ($view === 'invoices') {

            $q = $connection->table('accounting_invoices as i')
                ->selectRaw(('i.invoice_number,i.issue_date,i.invoice_type,'
                                    .'i.counterparty_name,i.net_total,i.vat_total,i.grand_total,'
                                    .'COALESCE((SELECT SUM(CASE WHEN s.settlement_kind IN '
                                    .'(\'refund\',\'supplier_refund\') THEN -s.amount ELSE s.amount '
                                    .'END) FROM accounting_invoice_settlements s WHERE '
                                    .'s.invoice_id=i.id),0) settled,i.grand_total+COALESCE((SELECT '
                                    .'SUM(CASE WHEN a.adjustment_type=\'debit\' THEN a.total_amount '
                                    .'ELSE -a.total_amount END) FROM accounting_invoice_adjustments '
                                    .'a WHERE a.invoice_id=i.id),0)-COALESCE((SELECT SUM(CASE WHEN '
                                    .'s.settlement_kind IN (\'refund\',\'supplier_refund\') THEN '
                                    .'-s.amount ELSE s.amount END) FROM '
                                    .'accounting_invoice_settlements s WHERE s.invoice_id=i.id),0) '
                                    .'balance'))
                ->whereRaw('i.issue_date BETWEEN ? AND ?', [$from, $to])
                ->orderByRaw('i.issue_date,i.id')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $headers = [
                'رقم الفاتورة',
                'التاريخ',
                'نوع الفاتورة',
                'الطرف',
                'الصافي ر.س',
                'VAT ر.س',
                'الإجمالي ر.س',
                'المسدد ر.س',
                'الرصيد ر.س',
            ];
            $rows = $q->map(static fn (array $row): array => array_values($row))->all();
            $numeric = [4, 5, 6, 7, 8];
        } elseif ($view === 'bank'
            && $this->siteContextService->queryId('accounting_bank_reconciliations', 'reconciliation_id') > 0) {
            $rec = $this->adminBankReconciliationService->accountingBankRecGet(
                $connection,
                $this->siteContextService->queryId('accounting_bank_reconciliations', 'reconciliation_id')
            );
            $totals = $this->adminBankReconciliationService->accountingBankRecBookBalances($connection, $rec);
            $headers = [
                'القسم',
                'التاريخ / البند',
                'الوصف / القيد',
                'إيداع / مدين',
                'سحب / دائن',
                'الرصيد / المبلغ',
                'الحالة',
            ];
            $rows = [];
            $rows[] = [
                'ملخص',
                $rec['period_start'].' إلى '.$rec['period_end'],
                $rec['account_code'].' · '.$rec['account_name'],
                null,
                null,
                (float) $rec['opening_balance'],
                'رصيد افتتاحي البنك',
            ];
            $rows[] = [
                'ملخص',
                '',
                'رصيد افتتاحي دفتر الأستاذ',
                null,
                null,
                $totals['book_opening'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'فرق الافتتاح بعد العناصر المعلقة',
                null,
                null,
                $totals['opening_difference'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'حركات كشف البنك خلال الفترة',
                null,
                null,
                $totals['statement_movement'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'رصيد نهاية كشف البنك',
                null,
                null,
                (float) $rec['closing_balance'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'إيداعات دفتر معلقة',
                null,
                null,
                $totals['outstanding_deposits'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'مدفوعات دفتر معلقة',
                null,
                null,
                $totals['outstanding_withdrawals'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'رصيد البنك المعدل',
                null,
                null,
                $totals['adjusted_bank'],
                '',
            ];
            $rows[] = [
                'ملخص',
                '',
                'رصيد نهاية دفتر الأستاذ',
                null,
                null,
                $totals['book_closing'],
                '',
            ];
            $rows[] = ['ملخص', '', 'فرق النهاية', null, null, $totals['difference'], ''];
            $rows[] = [
                'ملخص',
                '',
                'فرق حركة الكشف إلى رصيد النهاية',
                null,
                null,
                $totals['statement_balance_difference'],
                '',
            ];

            $q = $connection->table('accounting_bank_statement_lines')
                ->where('reconciliation_id', $rec['id'])
                ->orderByRaw('statement_date,id')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            foreach ($q as $line) {

                $mq = $connection->table('accounting_bank_reconciliation_matches as m')
                    ->join('accounting_lines as l', 'l.id', '=', 'm.accounting_line_id')
                    ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
                    ->selectRaw('m.accounting_line_id,e.entry_date,e.description,l.debit-l.credit '
                    .'signed_amount')
                    ->where('m.bank_statement_line_id', $line['id'])
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $matches = $mq->all();
                $matchText = $matches ? implode(
                    ' | ',
                    array_map(
                        fn ($m) => '#'.$m['accounting_line_id'].' '.$m['entry_date'].' '
                            .$m['description'],
                        $matches
                    )
                ) : 'غير مطابق';
                $signed = (float) $line['signed_amount'];
                $rows[] = [
                    'كشف البنك',
                    $line['statement_date'],
                    $line['description'].' '.($line['reference'] ?? ''),
                    max(0, $signed),
                    max(0, -$signed),
                    $signed,
                    $matchText,
                ];
            }

            $q = $connection->table('accounting_lines as l')
                ->join('accounting_entries as e', 'e.id', '=', 'l.entry_id')
                ->select('l.id', 'e.entry_date', 'e.description', 'l.debit', 'l.credit')
                ->where('l.account_id', $rec['account_id'])
                ->where('e.entry_date', '<=', $rec['period_end'])
                ->whereRaw(('NOT EXISTS(SELECT 1 FROM '
                                    .'accounting_bank_reconciliation_matches m WHERE ')
                .'m.accounting_line_id=l.id)')
                ->orderByRaw('e.entry_date,l.id')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            foreach ($q as $line) {
                $signed = (float) $line['debit'] - (float) $line['credit'];
                $rows[] = [
                    'دفتر أستاذ معلّق',
                    $line['entry_date'],
                    '#'.$line['id'].' · '.$line['description'],
                    (float) $line['debit'],
                    (float) $line['credit'],
                    $signed,
                    $signed > 0 ? 'إيداع لم يظهر بالبنك' : 'سحب لم يظهر بالبنك',
                ];
            }
            $numeric = [3, 4, 5];
        } elseif ($view === 'bank') {

            $q = $connection->table('accounting_bank_statement_lines as s')
                ->join('accounting_accounts as a', 'a.id', '=', 's.account_id')
                ->selectRaw(('s.statement_date,a.code,a.name_ar,s.description,s.reference,'
                                    .'s.signed_amount,IF(s.matched_line_id IS NULL,"غير مطابق",'
                                    .'CONCAT("سطر #",s.matched_line_id))'))
                ->whereRaw('s.statement_date BETWEEN ? AND ?', [$from, $to])
                ->orderByRaw('s.statement_date,s.id')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $headers = [
                'التاريخ',
                'رمز البنك',
                'الحساب',
                'الوصف',
                'المرجع',
                'المبلغ ر.س',
                'المطابقة',
            ];
            $rows = $q->map(static fn (array $row): array => array_values($row))->all();
            $numeric = [5];
        } else {

            $exportQuery = $connection->table('accounting_entries as e')
                ->join('accounting_lines as l', 'l.entry_id', '=', 'e.id')
                ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
                ->leftJoin('accounting_cost_centers as cc', 'cc.id', '=', 'l.cost_center_id')
                ->select('e.entry_date', 'e.id', 'e.source_type', 'e.description', 'e.supplier', 'a.code',
                    'a.name_ar', 'cc.code as cost_center_code', 'l.debit', 'l.credit', 'e.currency_code',
                    'e.exchange_rate',
                    'l.foreign_debit', 'l.foreign_credit');
            if ($view === 'journal') {
                if ($from !== '') {
                    $exportQuery->where('e.entry_date', '>=', $from);
                }
                if ($to !== '') {
                    $exportQuery->where('e.entry_date', '<=', $to);
                }
                $entryType = trim((string) ($this->request->query('entry_type') ?? ''));
                $validEntryTypes = [
                    'manual', 'reversal', 'asset_depreciation', 'invoice_sale', 'invoice_purchase', 'asset_purchase_invoice',
                    'receipt', 'booking', 'settlement', 'payment', 'expense', 'invoice_credit',
                    'invoice_debit', 'fx_revaluation', 'payroll',
                ];
                if (in_array($entryType, $validEntryTypes, true)) {
                    $exportQuery->where('e.source_type', $entryType);
                }
                $invoiceFilter = trim((string) ($this->request->query('invoice') ?? ''));
                if ($invoiceFilter !== '') {
                    $invoiceLike = '%'.$invoiceFilter.'%';
                    $exportQuery->where(function ($query) use ($invoiceLike): void {
                        $query->whereExists(function ($invoiceQuery) use ($invoiceLike): void {
                            $invoiceQuery->selectRaw('1')->from('accounting_invoices as ai')
                                ->whereColumn('ai.journal_entry_id', 'e.id')
                                ->where(function ($match) use ($invoiceLike): void {
                                    $match->where('ai.invoice_number', 'like', $invoiceLike)
                                        ->orWhere('ai.counterparty_name', 'like', $invoiceLike);
                                });
                        })->orWhereExists(function ($settlementQuery) use ($invoiceLike): void {
                            $settlementQuery->selectRaw('1')->from('accounting_invoice_settlements as ais')
                                ->join('accounting_invoices as asi', 'asi.id', '=', 'ais.invoice_id')
                                ->whereColumn('ais.entry_id', 'e.id')
                                ->where(function ($match) use ($invoiceLike): void {
                                    $match->where('asi.invoice_number', 'like', $invoiceLike)
                                        ->orWhere('asi.counterparty_name', 'like', $invoiceLike);
                                });
                        });
                    });
                }
                $search = trim((string) ($this->request->query('search') ?? ''));
                if ($search !== '') {
                    $searchLike = '%'.$search.'%';
                    $exportQuery->where(function ($query) use ($searchLike): void {
                        $query->whereRaw('CAST(e.id AS CHAR) LIKE ?', [$searchLike])
                            ->orWhere('e.description', 'like', $searchLike)
                            ->orWhere('e.supplier', 'like', $searchLike)
                            ->orWhere('l.line_description', 'like', $searchLike)
                            ->orWhere('a.code', 'like', $searchLike)
                            ->orWhere('a.name_ar', 'like', $searchLike);
                    });
                }
            } else {
                $exportQuery->whereRaw('e.entry_date BETWEEN ? AND ?', [$from, $to]);
            }
            $q = $exportQuery->orderByRaw('e.entry_date,e.id,l.id')->get()
                ->map(static fn (object $row): array => (array) $row);
            $headers = [
                'التاريخ',
                'رقم القيد',
                'نوع المستند',
                'البيان',
                'الطرف',
                'رمز الحساب',
                'الحساب',
                'مركز التكلفة',
                'مدين ر.س',
                'دائن ر.س',
                'العملة',
                'سعر الصرف',
                'مدين بالعملة',
                'دائن بالعملة',
            ];
            $rows = $q->map(static fn (array $row): array => array_values($row))->all();
            $numeric = [8, 9, 11, 12, 13];
        }
        $titles = [
            'trial' => 'ميزان المراجعة',
            'invoices' => 'الفواتير والتسويات',
            'bank' => 'مطابقة البنك',
            'ledger' => 'دفتر الأستاذ',
            'journal' => 'قيود اليومية',
            'receipt' => 'سندات القبض',
            'payment' => 'سندات الصرف',
        ];
        $title = $titles[$view] ?? 'تقرير المحاسبة';
        $this->xlsxExportService->adminDownloadXlsx(
            'wijha-accounting-'.$view.'.xlsx',
            $title,
            $headers,
            $rows,
            $numeric,
            'الفترة: '.$from.' إلى '.$to,
            $totalsRow
        );
    }

    public function accountingInvoiceBalance(ConnectionInterface $connection, int $invoiceId, bool $lock =
        false): float
    {
        $q = $connection->table('accounting_invoices as i')
            ->leftJoin('accounting_invoice_adjustments as a',
                'a.invoice_id', '=', 'i.id')
            ->selectRaw(('i.grand_total + COALESCE(SUM(CASE WHEN '
                    .'a.adjustment_type=\'debit\' THEN a.total_amount ELSE '
                    .'-a.total_amount END),0) - COALESCE((SELECT SUM(CASE WHEN '
                    .'s.settlement_kind IN (\'refund\',\'supplier_refund\') THEN '
                    .'-s.amount ELSE s.amount END) FROM '
                    .'accounting_invoice_settlements s WHERE s.invoice_id=i.id),0) '
                    .'AS balance'))
            ->where('i.id', $invoiceId)
            ->groupBy('i.id', 'i.grand_total')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $value = (array_values($q->first(null, []))[0] ?? false);
        if ($value === false) {
            throw new \DomainException('الفاتورة غير موجودة.');
        }

        return round((float) $value, 2);
    }

    public function accountingMiniAdjustmentForm(int $invoiceId): string
    {
        return $this->views->make(
            'admin.accounting-controls.accounting-mini-adjustment-form.btn',
            [
                'siteContextService' => $this->siteContextService,
                'invoiceId' => $invoiceId ?? null,
            ]
        )->render();
    }

    public function accountingMiniRefundForm(int $invoiceId, string $type): string
    {
        $mode = $type === 'sales' ? 'refund' : 'supplier_refund';

        return $this->views->make(
            'admin.accounting-controls.accounting-mini-refund-form.btn',
            [
                'siteContextService' => $this->siteContextService,
                'invoiceId' => $invoiceId ?? null,
                'mode' => $mode ?? null,
                'adminAccountingService' => $this->adminAccountingService,
            ]
        )->render();
    }

    public function accountingMiniSettlementForm(int $invoiceId, string $type): string
    {
        $mode = $type === 'sales' ? 'receipt' : 'payment';
        $fee = $type === 'sales' ? $this->views->make('admin.accounting-controls.accounting-mini-settlement-form.input') : '';
        $balance = $this->accountingInvoiceBalance($this->connection, $invoiceId);
        $form = $balance > 0.005 ? $this->views->make(
            'admin.accounting-controls.accounting-mini-settlement-form.btn',
            [
                'siteContextService' => $this->siteContextService,
                'mode' => $mode ?? null,
                'invoiceId' => $invoiceId ?? null,
                'fee' => $fee ?? null,
                'adminAccountingService' => $this->adminAccountingService,
                'type' => $type ?? null,
            ]
        )->render() : '';
        if ($type !== 'sales') {
            return $form !== '' ? $form : 'مسدد';
        }
        $invoice = $this->connection->table('accounting_invoices')->where('id', $invoiceId)->first();
        $alreadyPaid = (float) $this->connection->table('accounting_supplier_payments')
            ->where('invoice_id', $invoiceId)->sum('amount');
        $supplierBalance = round((float) ($invoice->supplier_payable_total ?? 0) - $alreadyPaid, 2);
        if ($supplierBalance <= 0.005) {
            return $form !== '' ? $form : 'مسدد';
        }
        $supplierPayment = $this->views->make('admin.accounting-controls.accounting-mini-supplier-payment-form.btn', [
            'siteContextService' => $this->siteContextService,
            'invoiceId' => $invoiceId,
            'supplierBalance' => $supplierBalance,
            'adminAccountingService' => $this->adminAccountingService,
        ])->render();

        return $form.$supplierPayment;
    }
}
