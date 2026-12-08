<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

#[Scoped]
final class AdminAccountingCompletionService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingControlsService $adminAccountingControlsService,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly CatalogTranslations $catalogTranslations,
        private readonly AdminInvoicingService $adminInvoicingService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly AccountingAttachmentService $accountingAttachmentService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    /** Reconciliation, FX revaluation, fixed assets and internal payroll tools. */
    public function openingBalance(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->saveOpeningBalance($connection)
        );
    }

    private function saveOpeningBalance(ConnectionInterface $connection): void
    {
            $type = (string) ($this->request->post('party_type') ?? '');
            $party = trim((string) ($this->request->post('party_name') ?? ''));
            $date = (string) ($this->request->post('opening_date') ?? '');
            $amount = filter_var($this->request->post('amount') ?? null, FILTER_VALIDATE_FLOAT);
            $booking = (int) ($this->request->post('booking_id') ?? 0);
            $description = trim((string) ($this->request->post('description') ?? ''));
            if (! in_array($type, ['customer', 'supplier'], true)
                || mb_strlen($party) < 2
                || mb_strlen($party) > 190
                || ! $this->siteContextService->validDate($date)
                || $amount === false
                || $amount <= 0
                || $amount > 999999999
                || mb_strlen($description) < 3
                || mb_strlen($description) > 250) {
                throw new \DomainException('أدخل نوع الطرف واسمه وتاريخ الرصيد ومبلغه وبيانًا صحيحًا.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $connection->beginTransaction();
            if ($booking > 0) {

                $q = $connection->table('bookings as b')
                    ->selectRaw(('b.total,b.status,NOT EXISTS(SELECT 1 FROM accounting_invoices '
                                                .'i WHERE ')
                    .'i.booking_id=b.id) no_invoice,NOT EXISTS(SELECT 1 FROM '
                    .('accounting_party_opening_balances x WHERE x.booking_id=b.id) '
                        .'no_opening'))
                    ->where('b.id', $booking)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $b = $q->first(null, false);
                if (! $b || $type !== 'customer' || $b['status'] !== 'pending_payment'
                    || ! $b['no_invoice']
                    || ! $b['no_opening']
                    || abs((float) $b['total'] - (float) $amount) > 0.01) {
                    throw new \DomainException(
                        ('لربط حجز قديم، استخدم حجزًا غير مدفوع بلا فاتورة أو رصيد '
                            .'سابق، وبقيمة تساوي ')
                            .'إجمالي الحجز.'
                    );
                }
            }
            $partyAccount = $this->adminInvoicingService->accountingInvoiceLeaf(
                $connection,
                $type === 'customer' ? '1200' : '2200',
                $type === 'customer' ? '12%' : '22%'
            );
            $openingEquity = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '3100',
                '31%');
            $source = 'opening-'.bin2hex(random_bytes(10));
            $entryDescription = 'رصيد افتتاحي '
                .($type === 'customer' ? 'عميل ' : 'مورد ')
                .$party
                .' · '
                .$description;
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => $entryDescription,
                    'source_type' => 'manual',
                    'source_id' => $source,
                    'supplier' => $party,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $v = number_format((float) $amount, 2, '.', '');

            if ($type === 'customer') {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $partyAccount,
                            'debit' => $v,
                            'credit' => '0.00',
                            'line_description' => 'رصيد افتتاحي للعميل',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $openingEquity,
                            'debit' => '0.00',
                            'credit' => $v,
                            'line_description' => 'مقابل أرصدة مرحلة',
                        ],
                    ]);
            } else {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $openingEquity,
                            'debit' => $v,
                            'credit' => '0.00',
                            'line_description' => 'مقابل أرصدة مرحلة',
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $partyAccount,
                            'debit' => '0.00',
                            'credit' => $v,
                            'line_description' => 'رصيد افتتاحي للمورد',
                        ],
                    ]);
            }
            $connection->table('accounting_party_opening_balances')
                ->insert([
                    'party_type' => $type,
                    'party_name' => $party,
                    'opening_date' => $date,
                    'amount' => $v,
                    'booking_id' => $booking ?: null,
                    'description' => $description,
                    'entry_id' => $entry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit(
                'accounting_opening',
                (string) $entry,
                'إثبات رصيد افتتاحي للطرف '.$party
            );
            $connection->commit();
            $this->siteContextService->flash('تم إثبات الرصيد الافتتاحي وربطه بدفتر الأستاذ.');
            
    }
    public function revalueCurrency(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->saveFxRevaluation($connection)
        );
    }

    private function saveFxRevaluation(ConnectionInterface $connection): void
    {
            $currency = strtoupper(trim((string) ($this->request->post('currency_code') ?? '')));
            $date = (string) ($this->request->post('revaluation_date') ?? '');
            $rate = filter_var($this->request->post('closing_rate') ?? null, FILTER_VALIDATE_FLOAT);
            if (! preg_match('/^[A-Z]{3}$/', $currency) || $currency === 'SAR'
                || ! $this->siteContextService->validDate($date)
                || $rate === false
                || $rate <= 0
                || $rate > 1000000) {
                throw new \DomainException('اختر عملة أجنبية وتاريخ إقفال وسعر صرف موجبًا بالريال.');
            }

            $cq = $connection->table('accounting_currencies')
                ->selectRaw('1')
                ->where('currency_code', $currency)
                ->where('active', 1)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (array_values($cq->first(null, []))[0] ?? false)) {
                throw new \DomainException('العملة غير مفعلة في سجل العملات.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_fx_revaluations')
                ->selectRaw('1')
                ->where('currency_code', $currency)
                ->where('revaluation_date', $date)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException(
                    ('سبق ترحيل إعادة تقييم لهذه العملة في هذا التاريخ. اعكس القيد '
                        .'قبل إعادة الترحيل.')
                );
            }

            $q = $connection->query()
                ->fromRaw('accounting_accounts a JOIN accounting_account_hierarchy h ON '
.'h.account_id=a.id LEFT JOIN accounting_lines l ON l.account_id=a.id '
.('LEFT JOIN accounting_entries e ON e.id=l.entry_id AND '
    .'e.entry_date<=? ')
.'AND e.currency_code=?', [$date, $currency])
                ->selectRaw('a.id,a.code,a.name_ar,a.account_type,COALESCE(SUM(CASE WHEN e.id IS '
                .('NULL THEN 0 ELSE l.debit-l.credit END),0) local_net,'
                    .'COALESCE(SUM(CASE ')
                .'WHEN e.id IS NULL THEN 0 ELSE '
                .('COALESCE(l.foreign_debit,0)-COALESCE(l.foreign_credit,0) END),'
                    .'0) foreign_net'))
                ->whereRaw('a.account_type IN (\'asset\',\'liability\')')
                ->where('h.is_group', 0)
                ->where('a.active', 1)
                ->groupByRaw('a.id')
                ->havingRaw('ABS(foreign_net)>0.00005')
                ->orderByRaw('a.code')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $exposures = $q->all();
            $lines = [];
            $gain = 0.0;
            foreach ($exposures as $x) {
                $sign = $x['account_type'] === 'asset' ? 1 : -1;
                $localNormal = $sign * (float) $x['local_net'];
                $foreignNormal = $sign * (float) $x['foreign_net'];
                $delta = round($foreignNormal * (float) $rate - $localNormal, 2);
                if (abs($delta) < 0.01) {
                    continue;
                }
                $accountDelta = $sign * $delta;
                $lines[] = [
                    'account' => (int) $x['id'],
                    'debit' => max(0, $accountDelta),
                    'credit' => max(0, -$accountDelta),
                    'memo' => 'تسوية القيمة الدفترية · '.$currency.' · '
                        .$x['code'],
                ];
                $gain += $x['account_type'] === 'asset' ? $delta : -$delta;
            }
            if (! $lines) {
                throw new \DomainException(
                    ('لا توجد أرصدة أجنبية قابلة لإعادة التقييم في حسابات الأصول أو '
                        .'الالتزامات ')
                        .'حتى التاريخ المحدد.'
                );
            }
            $gainAccount = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '4400', '44%');
            $lossAccount = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '5400', '54%');
            $gain = round($gain, 2);
            if ($gain > 0) {
                $lines[] = [
                    'account' => $gainAccount,
                    'debit' => 0.0,
                    'credit' => $gain,
                    'memo' => 'أرباح فروق عملة',
                ];
            } elseif ($gain < 0) {
                $lines[] = [
                    'account' => $lossAccount,
                    'debit' => abs($gain),
                    'credit' => 0.0,
                    'memo' => 'خسائر فروق عملة',
                ];
            }
            $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
            $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);
            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new \DomainException('تعذر موازنة قيد فروق العملة؛ راجع الأرصدة الأجنبية غير الطبيعية.');
            }
            $source = 'fx-'.$currency.'-'.$date;
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => 'إعادة تقييم أرصدة العملة '.$currency
                                                .' بسعر إقفال '
                                                .$rate,
                    'source_type' => 'fx_revaluation',
                    'source_id' => $source,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                    'currency_code' => $currency,
                    'exchange_rate' => number_format((float) $rate, 8, '.', ''),
                ]);

            foreach ($lines as $line) {
                $ins = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $line['account'],
                        'debit' => $line['debit'],
                        'credit' => $line['credit'],
                        'line_description' => $line['memo'],
                    ]);
            }
            $connection->table('accounting_fx_revaluations')
                ->insert([
                    'currency_code' => $currency,
                    'revaluation_date' => $date,
                    'closing_rate' => number_format((float) $rate, 8, '.', ''),
                    'entry_id' => $entry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit(
                'accounting_fx',
                (string) $entry,
                'إعادة تقييم '.$currency.' بسعر '.$rate
            );
            $connection->commit();
            $this->siteContextService->flash(
                'تم ترحيل قيد إعادة تقييم '.$currency
                    .' رقم #'
                    .$entry
                    .'.'
            );
            
    }
    public function createAsset(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->saveFixedAsset($connection)
        );
    }

    private function saveFixedAsset(ConnectionInterface $connection): void
    {
            $name = trim((string) ($this->request->post('asset_name') ?? ''));
            $date = (string) ($this->request->post('acquisition_date') ?? '');
            $cost = filter_var($this->request->post('cost') ?? null, FILTER_VALIDATE_FLOAT);
            $life = filter_var(
                $this->request->post('useful_life_months') ?? null,
                FILTER_VALIDATE_INT
            );
            $residual = filter_var($this->request->post('residual_value') ?? 0, FILTER_VALIDATE_FLOAT);
            $cash = (int) ($this->request->post('cash_account_id') ?? 0);
            $serviceDate = (string) ($this->request->post('in_service_date') ?: $date);
            $method = (string) ($this->request->post('depreciation_method') ?: 'straight_line');
            $rate = filter_var($this->request->post('declining_rate') ?? 20, FILTER_VALIDATE_FLOAT);
            $assetCode = trim((string) ($this->request->post('asset_code') ?? ''));
            $serial = trim((string) ($this->request->post('serial_number') ?? ''));
            $location = trim((string) ($this->request->post('location') ?? ''));
            $supplier = trim((string) ($this->request->post('supplier_name') ?? ''));
            $supplierInvoiceReference = trim((string) ($this->request->post('supplier_invoice_reference') ?? ''));
            $supplierVat = preg_replace('/\s+/', '', (string) ($this->request->post('supplier_vat_number') ?? ''));
            $taxCategory = (string) ($this->request->post('tax_category') ?? 'standard');
            $paymentStatus = (string) ($this->request->post('payment_status') ?? '');
            $paidAmountInput = filter_var($this->request->post('paid_amount') ?? null, FILTER_VALIDATE_FLOAT);
            if (mb_strlen($name) < 2 || mb_strlen($name) > 190
                || mb_strlen($supplier) < 2 || mb_strlen($supplier) > 190
                || mb_strlen($supplierInvoiceReference) < 1 || mb_strlen($supplierInvoiceReference) > 80
                || $supplierVat !== '' && ! preg_match('/^\d{15}$/', $supplierVat)
                || ! in_array($taxCategory, ['standard', 'zero', 'exempt'], true)
                || ! in_array($paymentStatus, ['full', 'partial', 'unpaid'], true)
                || $paymentStatus === 'partial' && ($paidAmountInput === false || $paidAmountInput <= 0)
                || ! $this->siteContextService->validDate($date)
                || ! $this->siteContextService->validDate($serviceDate)
                || $serviceDate < $date
                || ! in_array($method, ['straight_line', 'declining_balance'], true)
                || ($method === 'declining_balance' && ($rate === false || $rate <= 0 || $rate > 100))
                || mb_strlen($assetCode) > 80 || mb_strlen($serial) > 120 || mb_strlen($location) > 190
                || $cost === false || $cost <= 0 || $cost > 999999999
                || $life === false || $life < 1 || $life > 600
                || $residual === false || $residual < 0 || $residual >= $cost) {
                throw new \DomainException('راجع بيانات الأصل وتواريخه والتكلفة والعمر وطريقة الإهلاك.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $connection->beginTransaction();
            $settings = $this->adminInvoicingService->accountingInvoiceSettings();
            if (mb_strlen(trim((string) ($settings['seller_name'] ?? ''))) < 2
                || ! preg_match('/^\d{15}$/', (string) ($settings['seller_vat_number'] ?? ''))) {
                throw new \DomainException('أكمل اسم المنشأة ورقمها الضريبي في إعدادات الفواتير قبل تسجيل اقتناء الأصل.');
            }
            $asset = (int) ($this->request->post('asset_account_id') ?: $this->adminInvoicingService->accountingInvoiceLeaf($connection, '1500', '15%'));
            $accum = $this->createAssetSubaccount(
                $connection,
                'asset',
                ['1590', '15'],
                'مجمع إهلاك '.$name,
            );
            $expense = $this->createAssetSubaccount(
                $connection,
                'expense',
                ['5310', '53', '54'],
                'مصروف إهلاك '.$name,
            );
            foreach ([[$asset, 'asset'], [$accum, 'asset'], [$expense, 'expense']] as [$accountId, $accountType]) {
                $valid = $connection->table('accounting_accounts as a')
                    ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                    ->where('a.id', $accountId)->where('a.active', 1)->where('h.is_group', 0)
                    ->where('a.account_type', $accountType)->exists();
                if (! $valid) { throw new \DomainException('اختر حسابًا نشطًا قابلًا للترحيل ونوعه مناسب.'); }
            }

            // Register the acquisition through the same linked purchase-invoice and payment-voucher
            // workflow used by the accounting module. The entered asset cost is the pre-tax amount.
            $net = round((float) $cost, 2);
            $vatRate = $taxCategory === 'standard' ? (float) ($settings['standard_vat_rate'] ?? 15) : 0.0;
            $vat = round($net * $vatRate / 100, 2);
            $gross = round($net + $vat, 2);
            $paidAmount = match ($paymentStatus) {
                'full' => $gross,
                'partial' => round((float) $paidAmountInput, 2),
                default => 0.0,
            };
            if ($paymentStatus === 'partial' && ($paidAmount <= 0 || $paidAmount >= $gross)) {
                throw new \DomainException('في السداد الجزئي يجب أن يكون المبلغ أكبر من صفر وأقل من إجمالي الفاتورة.');
            }
            if ($paymentStatus !== 'unpaid') {
                if ($cash < 1) {
                    throw new \DomainException('اختر حساب الصندوق أو البنك الذي تم السداد منه.');
                }
                $cashIsValid = $connection->table('accounting_accounts as a')
                    ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                    ->where('a.id', $cash)->where('a.active', 1)->where('h.is_group', 0)
                    ->where('a.account_type', 'asset')->whereRaw('a.code LIKE \'11%\'')->exists();
                if (! $cashIsValid) {
                    throw new \DomainException('اختر حساب صندوق أو بنك نشطًا.');
                }
            }
            $netValue = number_format($net, 2, '.', '');
            $vatValue = number_format($vat, 2, '.', '');
            $grossValue = number_format($gross, 2, '.', '');
            $invoiceId = (int) $connection->table('accounting_invoices')->insertGetId([
                'invoice_type' => 'purchase',
                'document_category' => 'purchase',
                'booking_id' => null,
                'issue_date' => $date,
                'payment_terms_days' => 0,
                'due_date' => $date,
                'counterparty_name' => $supplier,
                'supplier_name' => $supplier,
                'counterparty_vat_number' => $supplierVat ?: null,
                'counterparty_address' => null,
                'counterparty_reference' => $supplierInvoiceReference,
                'seller_name' => (string) $settings['seller_name'],
                'seller_vat_number' => (string) $settings['seller_vat_number'],
                'seller_cr_number' => ($settings['commercial_registration'] ?? '') ?: null,
                'seller_address' => ($settings['seller_address'] ?? '') ?: null,
                'seller_address_en' => ($settings['seller_address_en'] ?? '') ?: null,
                'seller_city' => ($settings['seller_city'] ?? '') ?: null,
                'seller_city_en' => ($settings['seller_city_en'] ?? '') ?: null,
                'standard_vat_rate' => number_format($vatRate, 2, '.', ''),
                'net_total' => $netValue,
                'vat_total' => $vatValue,
                'grand_total' => $grossValue,
                'notes' => 'فاتورة مشتريات لاقتناء الأصل الثابت: '.$name,
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
            $purchasePrefix = trim((string) ($settings['purchase_prefix'] ?? 'PUR')) ?: 'PUR';
            $invoiceNumber = $purchasePrefix.'-'.date('Y', strtotime($date)).'-'.str_pad((string) $invoiceId, 7, '0', STR_PAD_LEFT);
            $connection->table('accounting_invoices')->where('id', $invoiceId)->update(['invoice_number' => $invoiceNumber]);
            $connection->table('accounting_invoice_lines')->insert([
                'invoice_id' => $invoiceId,
                'line_number' => 1,
                'description' => 'اقتناء أصل ثابت: '.$name,
                'quantity' => '1.000',
                'unit_price' => $netValue,
                'account_id' => $asset,
                'cost_center_id' => null,
                'tax_category' => $taxCategory,
                'tax_rate' => number_format($vatRate, 2, '.', ''),
                'net_amount' => $netValue,
                'vat_amount' => $vatValue,
                'line_total' => $grossValue,
            ]);
            $invoiceEntry = $this->adminInvoicingService->accountingPostInvoiceJournal(
                $connection,
                $invoiceId,
                $invoiceNumber,
                'purchase',
                $date,
                $supplier,
                [[
                    'account_id' => $asset,
                    'net_amount' => $netValue,
                    'cost_center_id' => null,
                ]],
                $net,
                $vat,
                $gross,
            );
            $connection->table('accounting_entries')
                ->where('id', $invoiceEntry)
                ->update(['source_type' => 'asset_purchase_invoice']);
            $connection->table('accounting_invoices')->where('id', $invoiceId)->update([
                'journal_entry_id' => $invoiceEntry,
            ]);

            $ap = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '2200', '22%');
            $vatInputAccount = $vat > 0
                ? $this->adminInvoicingService->accountingInvoiceLeaf($connection, '1300', '13%')
                : null;
            $assetAccount = (array) $connection->table('accounting_accounts')->select('code', 'name_ar', 'name_en')->where('id', $asset)->first();
            $payableAccount = (array) $connection->table('accounting_accounts')->select('code', 'name_ar', 'name_en')->where('id', $ap)->first();
            $vatInput = $vatInputAccount
                ? (array) $connection->table('accounting_accounts')->select('code', 'name_ar', 'name_en')->where('id', $vatInputAccount)->first()
                : [];
            $assetLabelAr = trim((string) ($assetAccount['code'] ?? '').' · '.(string) ($assetAccount['name_ar'] ?? 'الأصول الثابتة'));
            $assetLabelEn = trim((string) ($assetAccount['code'] ?? '').' · '.(string) ($assetAccount['name_en'] ?? $assetAccount['name_ar'] ?? 'Fixed assets'));
            $payableLabelAr = trim((string) ($payableAccount['code'] ?? '').' · '.(string) ($payableAccount['name_ar'] ?? 'الموردون'));
            $payableLabelEn = trim((string) ($payableAccount['code'] ?? '').' · '.(string) ($payableAccount['name_en'] ?? $payableAccount['name_ar'] ?? 'Accounts payable'));
            $vatLabelAr = trim((string) ($vatInput['code'] ?? '').' · '.(string) ($vatInput['name_ar'] ?? 'ضريبة القيمة المضافة المدخلة'));
            $vatLabelEn = trim((string) ($vatInput['code'] ?? '').' · '.(string) ($vatInput['name_en'] ?? $vatInput['name_ar'] ?? 'Input VAT'));
            $paidValue = number_format($paidAmount, 2, '.', '');
            $remainingValue = number_format(max(0, round($gross - $paidAmount, 2)), 2, '.', '');
            $statusAr = match ($paymentStatus) {
                'full' => 'مدفوعة بالكامل', 'partial' => 'مدفوعة جزئيًا', default => 'آجلة وغير مدفوعة',
            };
            $statusEn = match ($paymentStatus) {
                'full' => 'paid in full', 'partial' => 'partially paid', default => 'unpaid and due',
            };
            $invoiceDescription = 'اقتناء الأصل الثابت '.$name.' ('.($assetCode ?: 'دون رمز').') من المورد '.$supplier
                .' بموجب فاتورة المشتريات '.$invoiceNumber.'، ورقم فاتورة المورد '.$supplierInvoiceReference
                .'؛ صافي التكلفة '.$netValue.' ر.س، وضريبة القيمة المضافة '.$vatValue.' ر.س، وإجمالي الفاتورة '
                .$grossValue.' ر.س. قيد الفاتورة: مدين '.$assetLabelAr.' بمبلغ '.$netValue.' ر.س'
                .($vat > 0 ? ' ومدين '.$vatLabelAr.' بمبلغ '.$vatValue.' ر.س' : '')
                .'، ودائن '.$payableLabelAr.' بمبلغ '.$grossValue.' ر.س. حالة الفاتورة: '.$statusAr
                .'؛ المسدد '.$paidValue.' ر.س، والمتبقي للمورد '.$remainingValue.' ر.س. رقم القيد '.$invoiceEntry.'.';
            $invoiceDescriptionEn = 'Fixed asset '.$name.' ('.($assetCode ?: 'no asset code').') purchased from '
                .$supplier.' under purchase invoice '.$invoiceNumber.'; supplier invoice reference '
                .$supplierInvoiceReference.'. Net cost: SAR '.$netValue.'; VAT: SAR '.$vatValue
                .'; invoice total: SAR '.$grossValue.'. Invoice posting: debit '.$assetLabelEn.' SAR '.$netValue
                .($vat > 0 ? ' and debit '.$vatLabelEn.' SAR '.$vatValue : '')
                .'; credit '.$payableLabelEn.' SAR '.$grossValue.'. Invoice status: '.$statusEn
                .'; paid: SAR '.$paidValue.'; supplier balance due: SAR '.$remainingValue
                .'. Journal entry #'.$invoiceEntry.'.';

            $paymentEntry = null;
            $voucherId = null;
            $voucherReference = '';
            if ($paidAmount > 0) {
                $cashAccount = (array) $connection->table('accounting_accounts')->select('code', 'name_ar', 'name_en')->where('id', $cash)->first();
                $paymentMethod = AccountingVoucherRegistry::accountPaymentMethod($cashAccount);
                $methodAr = [
                    'cash' => 'نقدًا', 'bank_transfer' => 'تحويلًا بنكيًا', 'card' => 'عبر الشبكة/البطاقة',
                    'cheque' => 'بشيك', 'electronic' => 'إلكترونيًا', 'other' => 'بطريقة أخرى',
                    'unspecified' => 'بطريقة غير محددة',
                ][$paymentMethod] ?? 'بطريقة غير محددة';
                $methodEn = [
                    'cash' => 'in cash', 'bank_transfer' => 'by bank transfer', 'card' => 'by card/network',
                    'cheque' => 'by cheque', 'electronic' => 'electronically', 'other' => 'by another method',
                    'unspecified' => 'by an unspecified method',
                ][$paymentMethod] ?? 'by an unspecified method';
                $accountAr = trim((string) ($cashAccount['name_ar'] ?? ''));
                $accountEn = trim((string) ($cashAccount['name_en'] ?? '')) ?: $accountAr;
                $paymentDescription = 'سداد '.$paidValue.' ر.س من فاتورة مشتريات الأصل الثابت '.$name.' للمورد '.$supplier
                    .'، رقم الفاتورة '.$invoiceNumber.' ورقم فاتورة المورد '.$supplierInvoiceReference
                    .'. قيد الصرف: مدين '.$payableLabelAr.' بمبلغ '.$paidValue.' ر.س، ودائن حساب '
                    .$accountAr.' بمبلغ '.$paidValue.' ر.س. طريقة السداد '.$methodAr
                    .'؛ المتبقي على الفاتورة '.$remainingValue.' ر.س. مرتبط بقيد فاتورة المشتريات رقم '.$invoiceEntry.'.';
                $paymentDescriptionEn = 'Payment of SAR '.$paidValue.' against fixed asset purchase invoice '
                    .$invoiceNumber.' for supplier '.$supplier.'; supplier invoice reference '
                    .$supplierInvoiceReference.'. Payment posting: debit '.$payableLabelEn.' SAR '.$paidValue
                    .' and credit '.$accountEn.' SAR '.$paidValue.'. Paid '.$methodEn
                    .'; remaining invoice balance: SAR '.$remainingValue.'. Linked purchase invoice journal entry #'.$invoiceEntry.'.';
                $paymentEntry = (int) $connection->table('accounting_entries')->insertGetId([
                    'entry_date' => $date,
                    'description' => $paymentDescription,
                    'description_en' => $paymentDescriptionEn,
                    'source_type' => 'settlement',
                    'source_id' => 'asset-buy-'.$invoiceId,
                    'supplier' => $supplier,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
                $connection->table('accounting_lines')->insert([
                    [
                        'entry_id' => $paymentEntry, 'account_id' => $ap, 'debit' => $paidValue, 'credit' => '0.00',
                        'line_description' => $paymentDescription, 'line_description_en' => $paymentDescriptionEn,
                    ],
                    [
                        'entry_id' => $paymentEntry, 'account_id' => $cash, 'debit' => '0.00', 'credit' => $paidValue,
                        'line_description' => $paymentDescription, 'line_description_en' => $paymentDescriptionEn,
                    ],
                ]);
                $connection->table('accounting_invoice_settlements')->insert([
                    'invoice_id' => $invoiceId,
                    'settlement_kind' => 'payment',
                    'settlement_date' => $date,
                    'amount' => $paidValue,
                    'cash_account_id' => $cash,
                    'entry_id' => $paymentEntry,
                    'reference' => $supplierInvoiceReference,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
                $voucherId = AccountingVoucherRegistry::record($connection, [
                    'voucher_type' => 'payment',
                    'voucher_date' => $date,
                    'party_name' => $supplier,
                    'description' => $paymentDescription,
                    'description_en' => $paymentDescriptionEn,
                    'amount' => $paidAmount,
                    'currency_code' => 'SAR',
                    'payment_method' => $paymentMethod,
                    'cash_account_id' => $cash,
                    'invoice_id' => $invoiceId,
                    'entry_id' => $paymentEntry,
                    'external_reference' => $supplierInvoiceReference,
                    'source_kind' => 'settlement',
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
                $voucherReference = (string) $connection->table('accounting_vouchers')->where('id', $voucherId)->value('reference_number');
                $paymentDescription .= ' رقم سند الصرف '.$voucherReference.'.';
                $paymentDescriptionEn .= ' Payment voucher reference: '.$voucherReference.'.';
                $invoiceDescription .= ' رقم سند الصرف المرتبط '.$voucherReference.'.';
                $invoiceDescriptionEn .= ' Linked payment voucher reference: '.$voucherReference.'.';
                $connection->table('accounting_entries')->where('id', $paymentEntry)->update([
                    'description' => $paymentDescription, 'description_en' => $paymentDescriptionEn,
                ]);
                $connection->table('accounting_lines')->where('entry_id', $paymentEntry)->update([
                    'line_description' => $paymentDescription, 'line_description_en' => $paymentDescriptionEn,
                ]);
                $connection->table('accounting_vouchers')->where('id', $voucherId)->update([
                    'description' => $paymentDescription, 'description_en' => $paymentDescriptionEn,
                ]);
            }
            $connection->table('accounting_entries')->where('id', $invoiceEntry)->update([
                'description' => $invoiceDescription, 'description_en' => $invoiceDescriptionEn,
            ]);
            $connection->table('accounting_lines')->where('entry_id', $invoiceEntry)->update([
                'line_description' => $invoiceDescription, 'line_description_en' => $invoiceDescriptionEn,
            ]);
            $id = (int) $connection->table('accounting_fixed_assets')
                ->insertGetId([
                    'asset_name' => $name,
                    'acquisition_date' => $date,
                    'in_service_date' => $serviceDate,
                    'depreciation_start_date' => $serviceDate,
                    'asset_code' => $assetCode ?: null,
                    'serial_number' => $serial ?: null,
                    'location' => $location ?: null,
                    'cost' => $netValue,
                    'useful_life_months' => $life,
                    'depreciation_method' => $method,
                    'declining_rate' => $method === 'declining_balance' ? number_format((float) $rate, 3, '.', '') : null,
                    'residual_value' => number_format((float) $residual, 2, '.', ''),
                    'asset_account_id' => $asset,
                    'accumulated_depreciation_account_id' => $accum,
                    'depreciation_expense_account_id' => $expense,
                    'purchase_entry_id' => $invoiceEntry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit('accounting_asset', (string) $id, 'تسجيل أصل ثابت '.
                $name);
            $this->accountingAttachmentService->storeFromRequest($connection, $this->request, [
                'entry_id' => $invoiceEntry,
                'invoice_id' => $invoiceId,
                'voucher_id' => $voucherId ?? null,
            ]);
            $connection->commit();
            $this->siteContextService->flash(
                $paymentStatus === 'unpaid'
                    ? 'تم تسجيل الأصل وإنشاء فاتورة مشتريات آجلة. لم يصدر سند صرف، ويمكن تسجيل السداد لاحقًا من تفاصيل الفاتورة.'
                    : ($paymentStatus === 'partial'
                        ? 'تم تسجيل الأصل وفاتورة المشتريات وسند صرف بالمبلغ المدفوع، وأُبقي المتبقي مستحقًا للمورد.'
                        : 'تم تسجيل الأصل وفاتورة المشتريات وسند الصرف بالسداد الكامل وربطها بالقيد ودفتر الأستاذ.')
            );
            
    }

    /** Create a posting account beneath the closest suitable chart group. */
    private function createAssetSubaccount(
        ConnectionInterface $connection,
        string $type,
        array $preferredCodes,
        string $name,
    ): int {
        $prefixes = $type === 'asset' ? ['15%'] : ['53%', '54%'];
        $parents = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->select('a.id', 'a.code', 'h.level')
            ->where('a.active', 1)
            ->where('a.account_type', $type)
            ->where('h.is_group', 1)
            ->where('h.level', '<', 4)
            ->where(function ($query) use ($preferredCodes, $prefixes): void {
                $query->whereIn('a.code', $preferredCodes);
                foreach ($prefixes as $prefix) {
                    $query->orWhere('a.code', 'like', $prefix);
                }
            })
            ->orderByRaw('CASE WHEN a.code IN ('.implode(',', array_fill(0, count($preferredCodes), '?')).') THEN 0 ELSE 1 END', $preferredCodes)
            ->orderByRaw('CHAR_LENGTH(a.code) DESC')
            ->orderBy('a.code')
            ->lockForUpdate()
            ->get();
        $parent = $parents->first();
        if (! $parent) {
            throw new \DomainException(
                $type === 'asset'
                    ? 'أضف مجموعة حسابات فرعية نشطة للأصول الثابتة في دليل الحسابات أولًا.'
                    : 'أضف مجموعة حسابات فرعية نشطة لمصروفات الإهلاك في دليل الحسابات أولًا.'
            );
        }

        $lastChild = $connection->table('accounting_account_hierarchy as h')
            ->join('accounting_accounts as child', 'child.id', '=', 'h.account_id')
            ->where('h.parent_id', $parent->id)
            ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(child.code, CHAR_LENGTH(?) + 1) AS UNSIGNED)), 0) AS last_code', [$parent->code])
            ->value('last_code');
        $next = (int) $lastChild + 1;
        if ($next > 99) {
            throw new \DomainException('لا توجد مساحة لرمز حساب جديد تحت مجموعة دليل الحسابات المختارة.');
        }
        $code = (string) $parent->code.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        $accountId = (int) $connection->table('accounting_accounts')->insertGetId([
            'code' => $code,
            'name_ar' => mb_substr($name, 0, 120),
            'name_en' => $this->catalogTranslations->forWrite(mb_substr($name, 0, 120), null),
            'account_type' => $type,
            'active' => 1,
        ]);
        $connection->table('accounting_account_hierarchy')
            ->where('account_id', $parent->id)
            ->update(['is_group' => 1]);
        $connection->table('accounting_account_hierarchy')->insert([
            'account_id' => $accountId,
            'parent_id' => $parent->id,
            'level' => (int) $parent->level + 1,
            'is_group' => 0,
        ]);

        return $accountId;
    }
    public function operateAsset(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) => $this->saveAssetOperation($connection));
    }

    private function saveAssetOperation(ConnectionInterface $connection): void
    {
        $assetId = (int) ($this->request->post('asset_id') ?? 0);
        $type = (string) ($this->request->post('operation_type') ?? '');
        $date = (string) ($this->request->post('operation_date') ?? '');
        $notes = trim((string) ($this->request->post('notes') ?? ''));
        $proceeds = filter_var($this->request->post('proceeds') ?? 0, FILTER_VALIDATE_FLOAT);
        $target = filter_var($this->request->post('target_book_value') ?? 0, FILTER_VALIDATE_FLOAT);
        $cash = (int) ($this->request->post('cash_account_id') ?? 0);
        $gain = (int) ($this->request->post('gain_account_id') ?? 0);
        $loss = (int) ($this->request->post('loss_account_id') ?? 0);
        if ($assetId < 1 || ! in_array($type, ['sale', 'writeoff', 'revaluation'], true)
            || ! $this->siteContextService->validDate($date) || mb_strlen($notes) > 250
            || $proceeds === false || $proceeds < 0 || $target === false || $target < 0) {
            throw new \DomainException('راجع الأصل ونوع الحركة والتاريخ والمبلغ.');
        }
        $this->adminAccountingControlsService->accountingAssertOpenDate($date);
        $connection->beginTransaction();
        $asset = $connection->table('accounting_fixed_assets')->where('id', $assetId)
            ->where('active', 1)->whereNull('disposed_at')->lockForUpdate()->first();
        if (! $asset) { throw new \DomainException('الأصل غير موجود أو سبق إيقافه.'); }
        if ($date < (string) $asset->acquisition_date) { throw new \DomainException('تاريخ الحركة يسبق تاريخ اقتناء الأصل.'); }
        $lastDepreciation = $connection->table('accounting_asset_depreciations as d')
            ->join('accounting_entries as e', 'e.id', '=', 'd.entry_id')
            ->where('d.asset_id', $assetId)->max('e.entry_date');
        if ($lastDepreciation && $date < (string) $lastDepreciation) {
            throw new \DomainException('تاريخ الحركة يسبق آخر إهلاك مرحّل؛ راجع القيود أولًا.');
        }
        if ($type === 'sale' && $proceeds > 999999999) { throw new \DomainException('متحصل البيع أكبر من الحد المسموح.'); }
        $base = (float) ($asset->current_basis ?? $asset->cost);
        $accumulated = (float) $connection->table('accounting_asset_depreciations')->where('asset_id', $assetId)->sum('amount');
        $book = max(0.0, round($base - $accumulated, 2));
        $lines = [];
        $operationAmount = 0.0;
        $accountType = static function (int $id, string $type) use ($connection): bool {
            return $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                ->where('a.id', $id)->where('a.active', 1)->where('h.is_group', 0)
                ->where('a.account_type', $type)->exists();
        };
        if ($type === 'revaluation') {
            if ($target === false || $target > 999999999) { throw new \DomainException('أدخل القيمة الدفترية الجديدة بشكل صحيح.'); }
            $delta = round((float) $target - $book, 2);
            if (abs($delta) < 0.01) { throw new \DomainException('القيمة الجديدة تساوي القيمة الدفترية الحالية.'); }
            $gainType = $delta > 0 ? 'revenue' : 'expense';
            if (! $accountType($gain, $gainType)) { throw new \DomainException('اختر حساب مكسب/خسارة نشطًا من نوع مناسب.'); }
            $v = number_format(abs($delta), 2, '.', '');
            if ($delta > 0) {
                $lines = [['account_id' => $asset->asset_account_id, 'debit' => $v, 'credit' => '0.00', 'line_description' => 'زيادة قيمة الأصل'], ['account_id' => $gain, 'debit' => '0.00', 'credit' => $v, 'line_description' => 'مكسب إعادة تقييم']];
            } else {
                $lines = [['account_id' => $loss, 'debit' => $v, 'credit' => '0.00', 'line_description' => 'خسارة إعادة تقييم'], ['account_id' => $asset->asset_account_id, 'debit' => '0.00', 'credit' => $v, 'line_description' => 'تخفيض قيمة الأصل']];
            }
            $connection->table('accounting_fixed_assets')->where('id', $assetId)->update(['current_basis' => number_format($base + $delta, 2, '.', '')]);
            $operationAmount = (float) $target;
        } else {
            if ($type === 'sale' && ($proceeds <= 0 || $cash < 1 || ! $accountType($cash, 'asset'))) {
                throw new \DomainException('أدخل متحصل البيع واختر حساب صندوق أو بنك نشطًا.');
            }
            if ($type === 'sale') {
                $gainLoss = round((float) $proceeds - $book, 2);
                $counterAccount = $gainLoss >= 0 ? $gain : $loss;
                $counterType = $gainLoss >= 0 ? 'revenue' : 'expense';
                if (abs($gainLoss) >= 0.01 && ! $accountType($counterAccount, $counterType)) {
                    throw new \DomainException('اختر حساب مكسب أو خسارة بيع نشطًا من النوع المناسب.');
                }
                if ($proceeds > 0) { $lines[] = ['account_id' => $cash, 'debit' => number_format((float) $proceeds, 2, '.', ''), 'credit' => '0.00', 'line_description' => 'متحصل بيع الأصل']; }
                if ($accumulated > 0) { $lines[] = ['account_id' => $asset->accumulated_depreciation_account_id, 'debit' => number_format($accumulated, 2, '.', ''), 'credit' => '0.00', 'line_description' => 'إقفال مجمع الإهلاك']; }
                if ($gainLoss > 0.005) { $lines[] = ['account_id' => $gain, 'debit' => '0.00', 'credit' => number_format($gainLoss, 2, '.', ''), 'line_description' => 'مكسب بيع أصل']; }
                if ($gainLoss < -0.005) { $lines[] = ['account_id' => $loss, 'debit' => number_format(abs($gainLoss), 2, '.', ''), 'credit' => '0.00', 'line_description' => 'خسارة بيع أصل']; }
                $operationAmount = (float) $proceeds;
            } else {
                if ($book > 0) {
                    if (! $accountType($loss, 'expense')) { throw new \DomainException('اختر حساب خسائر استبعاد نشطًا.'); }
                    $lines[] = ['account_id' => $loss, 'debit' => number_format($book, 2, '.', ''), 'credit' => '0.00', 'line_description' => 'خسارة استبعاد أصل'];
                }
                if ($accumulated > 0) { $lines[] = ['account_id' => $asset->accumulated_depreciation_account_id, 'debit' => number_format($accumulated, 2, '.', ''), 'credit' => '0.00', 'line_description' => 'إقفال مجمع الإهلاك']; }
                $operationAmount = $book;
            }
            $lines[] = ['account_id' => $asset->asset_account_id, 'debit' => '0.00', 'credit' => number_format($base, 2, '.', ''), 'line_description' => 'إخراج تكلفة الأصل من السجل'];
        }
        $entry = (int) $connection->table('accounting_entries')->insertGetId([
            'entry_date' => $date,
            'description' => match ($type) { 'sale' => 'بيع أصل ثابت · ', 'writeoff' => 'استبعاد أصل ثابت · ', default => 'إعادة تقييم أصل ثابت · ' }.$asset->asset_name,
            'source_type' => 'manual',
            'source_id' => 'asset-op-'.$assetId.'-'.bin2hex(random_bytes(8)),
            'created_by' => $this->adminAccountingService->accountingActor(),
        ]);
        foreach ($lines as &$line) { $line['entry_id'] = $entry; }
        unset($line);
        $connection->table('accounting_lines')->insert($lines);
        $connection->table('accounting_asset_operations')->insert([
            'asset_id' => $assetId, 'operation_type' => $type, 'operation_date' => $date,
            'amount' => number_format($operationAmount, 2, '.', ''), 'entry_id' => $entry,
            'notes' => $notes ?: null, 'created_by' => $this->adminAccountingService->accountingActor(),
        ]);
        if ($type !== 'revaluation') {
            $connection->table('accounting_fixed_assets')->where('id', $assetId)->update(['active' => 0, 'disposed_at' => $date]);
        }
        $this->adminToolsService->adminAudit('accounting_asset', (string) $assetId, 'ترحيل حركة أصل: '.$type.' · قيد '.$entry);
        $connection->commit();
        $this->siteContextService->flash('تم ترحيل حركة الأصل وربطها بقيد محاسبي رقم '.$entry.'.');
    }

    public function depreciate(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->postDepreciation($connection)
        );
    }

    private function postDepreciation(ConnectionInterface $connection): void
    {
            $month = (string) ($this->request->post('depreciation_month') ?? '');
            $assetId = (int) ($this->request->post('asset_id') ?? 0);
            if (! preg_match('/^\d{4}-\d{2}$/', $month)
                || ! checkdate((int) substr($month, 5, 2), 1, (int) substr($month, 0, 4))
                || $assetId < 1) {
                throw new \DomainException('اختر أصلًا وشهر إهلاك صحيحًا.');
            }
            $monthStart = $month.'-01';
            $date = (new \DateTimeImmutable($monthStart))->modify('last day of this month')->format('Y-m-d');
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_fixed_assets')
                ->where('id', $assetId)
                ->where('active', 1)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $a = $q->first(null, false);
            if (! $a) {
                throw new \DomainException('الأصل غير موجود أو موقوف.');
            }
            $startDate = (string) ($a['depreciation_start_date'] ?? $a['in_service_date'] ?? $a['acquisition_date']);
            if ($startDate > $date) {
                throw new \DomainException('تاريخ قيد الإهلاك يسبق تاريخ بدء استخدام الأصل.');
            }
            if ($connection->table('accounting_asset_depreciations')
                ->where('asset_id', $assetId)
                ->whereBetween('depreciation_month', [$monthStart, $date])
                ->exists()) {
                throw new \DomainException('تم ترحيل إهلاك هذا الأصل لهذا الشهر من قبل.');
            }

            $q = $connection->table('accounting_asset_depreciations')
                ->selectRaw('COALESCE(SUM(amount),0)')
                ->where('asset_id', $assetId)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $depreciated = (float) (array_values($q->first(null, []))[0] ?? false);
            $basis = (float) ($a['current_basis'] ?? $a['cost']);
            $remaining = $basis - (float) $a['residual_value'] - $depreciated;
            if (($a['depreciation_method'] ?? 'straight_line') === 'declining_balance') {
                $rate = (float) ($a['declining_rate'] ?? 20);
                $calculated = round(($basis - $depreciated) * $rate / 100 / 12, 2);
            } else {
                $periodsUsed = (int) $connection->table('accounting_asset_depreciations')
                    ->where('asset_id', $assetId)->count();
                $periodsRemaining = max(1, (int) $a['useful_life_months'] - $periodsUsed);
                $calculated = round($remaining / $periodsRemaining, 2);
            }
            $amount = round(min($remaining, $calculated), 2);
            if ($amount <= 0) {
                throw new \DomainException('تم استهلاك الأصل بالكامل أو لم يعد له مبلغ قابل للإهلاك.');
            }
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => 'إهلاك شهري · '.$a['asset_name'],
                    'source_type' => 'asset_depreciation',
                    'source_id' => 'asset-'.$assetId.'-'.$month,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $v = number_format($amount, 2, '.', '');
            $connection->table('accounting_lines')
                ->insert([
                    [
                        'entry_id' => $entry,
                        'account_id' => $a['depreciation_expense_account_id'],
                        'debit' => $v,
                        'credit' => '0.00',
                        'line_description' => 'مصروف الإهلاك',
                    ],
                    [
                        'entry_id' => $entry,
                        'account_id' => $a['accumulated_depreciation_account_id'],
                        'debit' => '0.00',
                        'credit' => $v,
                        'line_description' => 'مجمع الإهلاك',
                    ],
                ]);
            $connection->table('accounting_asset_depreciations')
                ->insert([
                    'asset_id' => $assetId,
                    'depreciation_month' => $monthStart,
                    'amount' => $v,
                    'entry_id' => $entry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit('accounting_asset', (string) $assetId, 'ترحيل إهلاك شهر '.
                $month);
            $connection->commit();
            $this->siteContextService->flash(
                'تم ترحيل إهلاك '.$a['asset_name'].' بمبلغ '
                    .$this->travelBookingService->money($amount)
                    .'.'
            );
            
    }
    public function saveEmployee(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->savePayrollEmployee($connection)
        );
    }

    private function savePayrollEmployee(ConnectionInterface $connection): void
    {
            $name = trim((string) ($this->request->post('employee_name') ?? ''));
            $ref = trim((string) ($this->request->post('employee_reference') ?? ''));
            $salary = filter_var(
                $this->request->post('monthly_salary') ?? null,
                FILTER_VALIDATE_FLOAT
            );
            if (mb_strlen($name) < 2 || mb_strlen($name) > 190 || mb_strlen($ref) > 80
                || $salary === false
                || $salary <= 0
                || $salary > 999999999) {
                throw new \DomainException('أدخل اسم الموظف وراتبًا شهريًا صحيحًا.');
            }
            $employeeId = (int) $connection->table('accounting_payroll_employees')
                ->insertGetId([
                    'employee_name' => $name,
                    'employee_reference' => $ref ?: null,
                    'monthly_salary' => number_format((float) $salary, 2, '.', ''),
                ]);
            $this->adminToolsService->adminAudit(
                'accounting_payroll',
                (string) $employeeId,
                'إضافة موظف لدفتر الرواتب'
            );
            $this->siteContextService->flash('تمت إضافة الموظف إلى سجل الرواتب الداخلي.');
            
    }
    public function createPayroll(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->createPayrollRun($connection)
        );
    }

    private function createPayrollRun(ConnectionInterface $connection): void
    {
            $month = (string) ($this->request->post('period_month') ?? '');
            $date = (string) ($this->request->post('payment_date') ?? '');
            if (! preg_match('/^\d{4}-\d{2}$/', $month)
                || ! checkdate((int) substr($month, 5, 2), 1, (int) substr($month, 0, 4))
                || ! $this->siteContextService->validDate($date)
                || substr($date, 0, 7) !== $month) {
                throw new \DomainException('اختر شهر راتب وتاريخ استحقاق من الشهر نفسه.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_payroll_employees')
                ->select('id', 'employee_name', 'monthly_salary')
                ->where('active', 1)
                ->orderByRaw('id')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $employees = $q->all();
            if (! $employees) {
                throw new \DomainException('لا يوجد موظفون نشطون في سجل الرواتب.');
            }
            $total = round(
                array_sum(array_map(fn ($e) => (float) $e['monthly_salary'], $employees)),
                2
            );
            if ($total <= 0) {
                throw new \DomainException('إجمالي الرواتب غير صالح.');
            }
            $expense = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '5320', '54%');
            $payable = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '2210', '22%');
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => 'استحقاق رواتب '.$month,
                    'source_type' => 'payroll',
                    'source_id' => 'payroll-'.$month,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $v = number_format($total, 2, '.', '');
            $connection->table('accounting_lines')
                ->insert([
                    [
                        'entry_id' => $entry,
                        'account_id' => $expense,
                        'debit' => $v,
                        'credit' => '0.00',
                        'line_description' => 'مصروف رواتب '.$month,
                    ],
                    [
                        'entry_id' => $entry,
                        'account_id' => $payable,
                        'debit' => '0.00',
                        'credit' => $v,
                        'line_description' => 'رواتب مستحقة',
                    ],
                ]);
            $run = (int) $connection->table('accounting_payroll_runs')
                ->insertGetId([
                    'period_month' => $month.'-01',
                    'payment_date' => $date,
                    'total_amount' => $v,
                    'entry_id' => $entry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);

            foreach ($employees as $e) {
                $ins = $connection->table('accounting_payroll_run_lines')
                    ->insert([
                        'payroll_run_id' => $run,
                        'employee_id' => $e['id'],
                        'amount' => $e['monthly_salary'],
                    ]);
            }
            $this->adminToolsService->adminAudit('accounting_payroll', (string) $run, 'ترحيل استحقاق رواتب '
                .$month);
            $connection->commit();
            $this->siteContextService->flash(
                'تم ترحيل استحقاق رواتب الشهر بإجمالي '
                    .$this->travelBookingService->money($total)
                    .'. سجل صرف الرواتب لاحقًا من سند صرف واربطه بحساب الرواتب المستحقة.'
            );
            
    }
    public function settlePayroll(): never
    {
        $this->runCompletionAction(fn (ConnectionInterface $connection) =>
            $this->recordPayrollSettlement($connection)
        );
    }

    private function recordPayrollSettlement(ConnectionInterface $connection): void
    {
            $runId = (int) ($this->request->post('payroll_run_id') ?? 0);
            $date = (string) ($this->request->post('settlement_date') ?? '');
            $amount = filter_var($this->request->post('amount') ?? null, FILTER_VALIDATE_FLOAT);
            $cash = (int) ($this->request->post('cash_account_id') ?? 0);
            if ($runId < 1 || ! $this->siteContextService->validDate($date)
                || $amount === false
                || $amount <= 0
                || $amount > 999999999
                || $cash < 1) {
                throw new \DomainException('راجع تاريخ ومبلغ سداد الرواتب وحساب البنك.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $connection->beginTransaction();

            $q = $connection->table('accounting_payroll_runs')
                ->where('id', $runId)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $run = $q->first(null, false);
            if (! $run) {
                throw new \DomainException('مسير الرواتب غير موجود.');
            }

            $q = $connection->table('accounting_payroll_settlements')
                ->selectRaw('COALESCE(SUM(amount),0)')
                ->where('payroll_run_id', $runId)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $paid = (float) (array_values($q->first(null, []))[0] ?? false);
            $open = round((float) $run['total_amount'] - $paid, 2);
            if ($amount > $open + 0.005) {
                throw new \DomainException('مبلغ الصرف يتجاوز المتبقي في مسير الرواتب.');
            }

            $q = $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                ->selectRaw('1')
                ->where('a.id', $cash)
                ->where('a.active', 1)
                ->where('h.is_group', 0)
                ->where('a.account_type', 'asset')
                ->whereRaw('a.code LIKE \'11%\'')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('اختر حساب صندوق أو بنك نشطًا.');
            }
            $payable = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '2210', '22%');
            $v = number_format((float) $amount, 2, '.', '');
            $source = 'payroll-payment-'.$runId.'-'.bin2hex(random_bytes(6));
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => 'صرف رواتب مسير '
                                                .substr((string) $run['period_month'], 0, 7),
                    'source_type' => 'payment',
                    'source_id' => $source,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $connection->table('accounting_lines')
                ->insert([
                    [
                        'entry_id' => $entry,
                        'account_id' => $payable,
                        'debit' => $v,
                        'credit' => '0.00',
                        'line_description' => 'تخفيض الرواتب المستحقة',
                    ],
                    [
                        'entry_id' => $entry,
                        'account_id' => $cash,
                        'debit' => '0.00',
                        'credit' => $v,
                        'line_description' => 'صرف رواتب',
                    ],
                ]);
            $connection->table('accounting_payroll_settlements')
                ->insert([
                    'payroll_run_id' => $runId,
                    'settlement_date' => $date,
                    'amount' => $v,
                    'cash_account_id' => $cash,
                    'entry_id' => $entry,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $this->adminToolsService->adminAudit('accounting_payroll', (string) $runId, 'سداد رواتب بمبلغ '
                .$v);
            $connection->commit();
            $this->siteContextService->flash('تم تسجيل سداد الرواتب وربطه بمسير الشهر.');
            
    }
    private function runCompletionAction(callable $operation): never
    {
        $connection = $this->connection;
        try {
            $operation($connection);
        } catch (\DomainException $e) {
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            $this->siteContextService->flash($e->getMessage());
        } catch (QueryException $e) {
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                $this->siteContextService->flash('يوجد تكرار في هذه الحركة أو مرجعها. راجع السجل قبل إعادة المحاولة.');
            } else {
                throw $e;
            }
        }
        $view = (string) ($this->request->post('return_view') ?? 'completion');
        if (! in_array($view, ['completion', 'invoices', 'assets', 'payroll'], true)) {
            $view = 'completion';
        }
        $this->travelBookingService->redirect('/admin/accounting?view='.$view);
    }

    private function assetOptions(ConnectionInterface $connection): string
    {
        $html = '';
        foreach ($connection->table('accounting_fixed_assets')->select('id', 'asset_name')
            ->where('active', 1)->whereNull('disposed_at')->orderBy('asset_name')->get() as $asset) {
            $html .= '<option value="'.(int) $asset->id.'">'.e((string) $asset->asset_name).'</option>';
        }
        return $html;
    }

    public function accountingCompletionRender(ConnectionInterface $connection, string $view): array
    {
        $panels = [];
        $requiredTables = match ($view) {
            'completion' => ['accounting_party_opening_balances'],
            'fx' => ['accounting_fx_revaluations', 'accounting_currencies'],
            'assets' => ['accounting_fixed_assets', 'accounting_asset_depreciations'],
            'payroll' => [
                'accounting_payroll_employees',
                'accounting_payroll_runs',
                'accounting_payroll_run_lines',
                'accounting_payroll_settlements',
            ],
            default => [],
        };
        if ($requiredTables) {
            $present = $connection->table('information_schema.tables')
                ->whereRaw('table_schema = DATABASE()')
                ->whereIn('table_name', $requiredTables)
                ->pluck('table_name')->all();
            $missing = array_values(array_diff($requiredTables, $present));
            if ($missing) {
                $panels[] = $this->views->make(
                    'admin.accounting-completion.accounting-completion-render.box',
                    ['missing' => $missing ?? null]
                );

                return $panels;
            }
        }
        if ($view === 'completion') {
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.box-2',
                ['siteContextService' => $this->siteContextService]
            );
            $q = $connection->table('accounting_party_opening_balances as o')
                ->join('accounting_entries as e', 'e.id', '=', 'o.entry_id')
                ->selectRaw('o.*,e.id entry_number')
                ->orderByRaw('o.opening_date DESC,o.id DESC')
                ->limit(250)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-3'] = true;
            foreach ($q as $r) {
                $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
                $responseData['r-rows1'][$rViewIndex1]['tr'] = [
                    'r' => $r ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['tr-2'] = ['q' => $q ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.panel-3',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }
        if ($view === 'fx') {
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.box-4',
                ['siteContextService' => $this->siteContextService]
            );
            foreach ($connection->table('accounting_currencies')
                ->select('currency_code', 'name_ar')
                ->where('active', 1)
                ->where('currency_code', '<>', 'SAR')
                ->orderByRaw('currency_code')
                ->get()
                ->map(static fn (object $row): array => (array) $row) as $c) {
                $panels[] = $this->views->make(
                    'admin.accounting-completion.accounting-completion-render.option',
                    ['c' => $c ?? null]
                );
            }
            $panels[] = $this->views->make('admin.accounting-completion.accounting-completion-render.btn');
            $q = $connection->table('accounting_fx_revaluations as r')
                ->join('accounting_entries as e', 'e.id', '=', 'r.entry_id')
                ->selectRaw('r.*,e.description')
                ->orderByRaw('r.revaluation_date DESC,r.id DESC')
                ->limit(100)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-5'] = true;
            foreach ($q as $r) {
                $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
                $responseData['r-rows1'][$rViewIndex1]['tr-3'] = ['r' => $r ?? null];
            }
            $responseData['tr-4'] = ['q' => $q ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.panel-7',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }
        if ($view === 'assets') {
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.box-6',
                [
                    'siteContextService' => $this->siteContextService,
                    'adminAccountingService' => $this->adminAccountingService,
                    'assetOptions' => $this->assetOptions($connection),
                ]
            );
            $q = $connection->table('accounting_fixed_assets as a')
                ->leftJoin('accounting_asset_depreciations as d', 'd.asset_id', '=', 'a.id')
                ->selectRaw('a.*,COALESCE(SUM(d.amount),0) depreciated,COUNT(d.id) depreciation_count,'
                    .'MAX(d.depreciation_month) last_depreciation_month, '
                    .'(SELECT name_ar FROM accounting_accounts WHERE id=a.accumulated_depreciation_account_id) '
                    .'accumulated_account_name, '
                    .'(SELECT name_en FROM accounting_accounts WHERE id=a.accumulated_depreciation_account_id) '
                    .'accumulated_account_name_en, '
                    .'(SELECT name_ar FROM accounting_accounts WHERE id=a.depreciation_expense_account_id) '
                    .'depreciation_account_name, '
                    .'(SELECT name_en FROM accounting_accounts WHERE id=a.depreciation_expense_account_id) '
                    .'depreciation_account_name_en')
                ->groupByRaw('a.id')
                ->orderByRaw('a.id DESC')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-7'] = true;
            foreach ($q as $a) {
                $responseData['a-rows1'][] = [
                    'a' => $a ?? null,
                    'travelBookingService' => $this->travelBookingService,
                    'catalogTranslations' => $this->catalogTranslations,
                ];
            }
            $responseData['tr-6'] = ['q' => $q ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.panel-11',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }
        if ($view === 'payroll') {
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.checkout-grid',
                ['siteContextService' => $this->siteContextService]
            );
            $q = $connection->table('accounting_payroll_employees')
                ->orderByRaw('active DESC,employee_name')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-8'] = true;
            foreach ($q as $e) {
                $responseData['e-rows1'][] = [
                    'e' => $e ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
            $responseData['tr-8'] = ['q' => $q ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.panel-13',
                ['sections' => $responseData ?? []],
            );
            $runs = $connection->table('accounting_payroll_runs as r')
                ->selectRaw(('r.*,COALESCE((SELECT SUM(s.amount) FROM '
                                    .'accounting_payroll_settlements ')
                .'s WHERE s.payroll_run_id=r.id),0) paid')
                ->orderByRaw('r.period_month DESC')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $responseData = [];
            $responseData['box-9'] = true;
            foreach ($runs as $r) {
                $rViewIndex1 = ($rViewIndex1 ?? -1) + 1;
                $remaining = round((float) $r['total_amount'] - (float) $r['paid'], 2);
                $responseData['r-rows1'][$rViewIndex1]['accounting-form'] = [
                    'r' => $r ?? null,
                    'travelBookingService' => $this->travelBookingService,
                    'remaining' => $remaining ?? null,
                    'siteContextService' => $this->siteContextService,
                    'adminAccountingService' => $this->adminAccountingService,
                ];
            }
            $responseData['tr-9'] = ['runs' => $runs ?? null];
            $panels[] = $this->views->make(
                'admin.accounting-completion.accounting-completion-render.panel-14',
                ['sections' => $responseData ?? []],
            );

            return $panels;
        }

        return [];
    }
}
