<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class AccountingInvoicePostService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingControlsService $adminAccountingControlsService,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly AdminInvoicingService $adminInvoicingService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly CustomerTaxInvoiceService $customerTaxInvoiceService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly AccountingAttachmentService $accountingAttachmentService,
        private readonly Request $request,
        private readonly Response $response,
        private readonly Factory $views,
    ) {}

    public function commissionRule(): never
    {
        $connection = $this->connection;
        $kind = (string) ($this->request->post('service_kind') ?? '');
        $supplier = trim((string) ($this->request->post('supplier_name') ?? ''));
        $ruleIdRaw = $this->request->post('commission_rule_id') ?? '';
        $ruleId = $ruleIdRaw === '' ? 0 : filter_var($ruleIdRaw, FILTER_VALIDATE_INT);
        $rate = filter_var(
            $this->request->post('commission_percent') ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $active = (($this->request->post('active') ?? null) !== null) ? 1 : 0;
        if (! in_array($kind, ['flight', 'hotel'], true) || $ruleId === false || $rate === false
            || ! is_finite((float) $rate)
            || (float) $rate < 0.01
            || (float) $rate > 99.98999999999999
            || mb_strlen($supplier) > 190
            || $supplier !== '' && mb_strlen($supplier) < 2) {
            $this->siteContextService->flash('أدخل نوع خدمة ونسبة عمولة بين 0.01% و99.99%.');
            $this->travelBookingService->redirect('/admin/accounting?view=commissions');
        }
        $id = 0;
        $connection->beginTransaction();
        try {
            $rules = $connection->table('accounting_commission_rules')
                ->select('id', 'service_kind', 'supplier_name', 'active')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ($ruleId > 0) {
                $current = $rules->first(static fn (array $row): bool => (int) $row['id'] === $ruleId);
                if (! $current) {
                    throw new \DomainException('قاعدة العمولة المطلوب تعديلها غير موجودة.');
                }
                foreach ($rules as $candidate) {
                    if ((string) $candidate['service_kind'] === $kind
                        && (int) $candidate['id'] !== $ruleId && $supplier !== ''
                        && $candidate['supplier_name'] !== null
                        && $this->adminInvoicingService->accountingSupplierNamesMatch(
                            (string) $candidate['supplier_name'],
                            $supplier
                        )) {
                        throw new \DomainException('يوجد مورد بهذا الاسم لنوع الخدمة نفسه؛ عدّل القاعدة الموجودة بدل تكرارها.');
                    }
                    if ((string) $candidate['service_kind'] === $kind
                        && (int) $candidate['id'] !== $ruleId && $supplier === ''
                        && $candidate['supplier_name'] === null) {
                        throw new \DomainException('توجد قاعدة افتراضية لهذا النوع بالفعل؛ عدّلها بدل إضافة قاعدة مكررة.');
                    }
                }
                $id = $ruleId;
            } else {
                $matches = $rules->filter(function (array $candidate) use ($supplier, $kind): bool {
                    if ((string) $candidate['service_kind'] !== $kind) {
                        return false;
                    }
                    if ($supplier === '') {
                        return $candidate['supplier_name'] === null;
                    }

                    return $candidate['supplier_name'] !== null
                        && $this->adminInvoicingService->accountingSupplierNamesMatch(
                            (string) $candidate['supplier_name'],
                            $supplier
                        );
                });
                if ($supplier !== '' && $matches->isNotEmpty()) {
                    throw new \DomainException('المورد مضاف بالفعل لهذا النوع. عدّل نسبته من قائمة قواعد الموردين بدل إضافته مرة أخرى.');
                }
                if ($supplier === '' && $matches->isNotEmpty()) {
                    $id = (int) $matches->first()['id'];
                }
            }
            $values = [
                'service_kind' => $kind,
                'supplier_name' => $supplier !== '' ? $supplier : null,
                'commission_percent' => number_format((float) $rate, 2, '.', ''),
                'active' => $active,
            ];
            if ($id > 0) {
                $connection->table('accounting_commission_rules')->where('id', $id)->update($values);
            } else {
                $id = (int) $connection->table('accounting_commission_rules')->insertGetId($values);
            }
            $connection->commit();
        } catch (\DomainException $e) {
            $connection->rollBack();
            $this->siteContextService->flash($e->getMessage());
            $this->travelBookingService->redirect('/admin/accounting?view=commissions');
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
        $this->adminToolsService->adminAudit(
            'accounting_commission',
            (string) $id,
            'تحديث نسبة عمولة '
                .($kind === 'flight' ? 'الطيران' : 'الفنادق')
                .($supplier ? ' · '.$supplier : ' الافتراضية')
        );
        $this->siteContextService->flash('تم حفظ قاعدة العمولة.');
        $this->travelBookingService->redirect('/admin/accounting?view=commissions');
    }

    public function commissionRuleInline(): void
    {
        $this->response->headers->set('Content-Type', 'application/json; charset=utf-8');
        $connection = $this->connection;
        try {
            $kind = (string) ($this->request->post('service_kind') ?? '');
            $supplier = trim((string) ($this->request->post('supplier_name') ?? ''));
            $bookingId = filter_var($this->request->post('booking_id') ?? null, FILTER_VALIDATE_INT);
            $rate = filter_var($this->request->post('commission_percent') ?? null, FILTER_VALIDATE_FLOAT);
            $active = ($this->request->post('active') ?? null) !== null;
            if (! in_array($kind, ['flight', 'hotel'], true) || $bookingId === false || $bookingId < 1
                || $rate === false || ! is_finite((float) $rate) || $rate < 0.01 || $rate > 99.99
                || mb_strlen($supplier) < 2 || mb_strlen($supplier) > 190 || ! $active) {
                throw new \DomainException('اكتب موردًا صحيحًا ونسبة بين 0.01% و99.99% مع تفعيل القاعدة.');
            }
            $connection->beginTransaction();
            $q = $connection->table('bookings as b')
                ->join('offers as o', 'o.id', '=', 'b.offer_id')
                ->selectRaw('b.*,o.title,o.kind,o.flight_details as offer_flight_details')
                ->where('b.id', $bookingId)
                ->whereIn('b.status', ['paid', 'paid_demo', 'company_credit'])
                ->whereRaw('NOT EXISTS (SELECT 1 FROM accounting_invoices i WHERE i.booking_id=b.id)')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $booking = $q->first(null, false);
            if (! $booking || ! in_array((string) $booking['kind'], ['flight', 'hotel'], true)) {
                throw new \DomainException('الحجز غير متاح لإضافة قاعدة مورد.');
            }
            if ((string) $booking['kind'] !== $kind) {
                throw new \DomainException('نوع المورد لا يطابق نوع الحجز.');
            }
            $expectedSupplier = $this->adminInvoicingService->accountingInvoiceBookingSupplier($booking);
            if ($expectedSupplier !== ''
                && ! $this->adminInvoicingService->accountingSupplierNamesMatch($expectedSupplier, $supplier)) {
                throw new \DomainException('المورد ونوع الخدمة يجب أن يطابقا المورد الموجود في التذكرة أو الفندق.');
            }
            $supplierName = $expectedSupplier !== '' ? $expectedSupplier : $supplier;
            if ($expectedSupplier === '') {
                $bookingSnapshot = json_decode((string) ($booking['flight_details'] ?? ''), true);
                $bookingSnapshot = is_array($bookingSnapshot) ? $bookingSnapshot : [];
                $bookingSnapshot['supplier_name'] = $supplierName;
                $connection->table('bookings')->where('id', $bookingId)->update([
                    'flight_details' => json_encode(
                        $bookingSnapshot,
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                    ),
                ]);
            }

            $rules = $connection->table('accounting_commission_rules')
                ->select('id', 'supplier_name', 'active')
                ->where('service_kind', $kind)
                ->whereNotNull('supplier_name')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $matches = $rules->filter(fn (array $row): bool =>
                $this->adminInvoicingService->accountingSupplierNamesMatch((string) $row['supplier_name'],
                    $supplierName));
            $target = $matches->first(static fn (array $row): bool => (bool) $row['active'])
                ?: $matches->first();
            $reactivated = false;
            if ($target) {
                $reactivated = ! (bool) $target['active'];
                foreach ($matches as $duplicate) {
                    if ((int) $duplicate['id'] !== (int) $target['id']) {
                        $connection->table('accounting_commission_rules')->where('id', (int) $duplicate['id'])
                            ->update(['active' => 0]);
                    }
                }
                $ruleId = (int) $target['id'];
                $connection->table('accounting_commission_rules')->where('id', $ruleId)->update([
                    'supplier_name' => $supplierName,
                    'commission_percent' => number_format((float) $rate, 2, '.', ''),
                    'active' => 1,
                ]);
                $created = false;
            } else {
                $ruleId = (int) $connection->table('accounting_commission_rules')->insertGetId([
                    'service_kind' => $kind,
                    'supplier_name' => $supplierName,
                    'commission_percent' => number_format((float) $rate, 2, '.', ''),
                    'active' => 1,
                ]);
                $created = true;
            }
            $this->adminToolsService->adminAudit(
                'accounting_commission',
                (string) $ruleId,
                ($created ? 'إضافة' : 'تحديث/تفعيل').' نسبة عمولة '
                    .($kind === 'flight' ? 'الطيران' : 'الفنادق').' · '.$supplierName
            );
            $connection->commit();
            $this->response->setContent(json_encode([
                'ok' => true,
                'id' => $ruleId,
                'service_kind' => $kind,
                'supplier_name' => $supplierName,
                'commission_percent' => (float) $rate,
                'active' => true,
                'created' => $created,
                'reactivated' => $reactivated,
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        } catch (\Throwable $e) {
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $this->response->setStatusCode(422);
            $this->response->setContent(json_encode([
                'ok' => false,
                'message' => $e instanceof \DomainException ? $e->getMessage() : 'تعذر حفظ قاعدة المورد. أعد المحاولة.',
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        }
        throw new HttpResponseException($this->response);
    }

    public function settings(): never
    {
        $connection = $this->connection;
        $name = trim((string) ($this->request->post('seller_name') ?? ''));
        $vat = preg_replace(
            '/\s+/',
            '',
            (string) ($this->request->post('seller_vat_number') ?? '')
        );
        $cr = trim((string) ($this->request->post('commercial_registration') ?? ''));
        $address = trim((string) ($this->request->post('seller_address') ?? ''));
        $addressEn = trim((string) ($this->request->post('seller_address_en') ?? ''));
        $city = trim((string) ($this->request->post('seller_city') ?? ''));
        $cityEn = trim((string) ($this->request->post('seller_city_en') ?? ''));
        $country = trim((string) ($this->request->post('country') ?? ''));
        $rate = filter_var(
            $this->request->post('standard_vat_rate') ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $prefix = strtoupper(trim((string) ($this->request->post('invoice_prefix') ?? 'INV')));
        $purchasePrefix = strtoupper(trim((string) ($this->request->post('purchase_prefix') ?? 'PUR')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 190
            || ! preg_match('/^\d{15}$/', $vat)
            || mb_strlen($cr) > 30
            || mb_strlen($address) > 250
            || mb_strlen($addressEn) > 250
            || mb_strlen($city) > 100
            || mb_strlen($cityEn) > 100
            || mb_strlen($country) > 100
            || $rate === false
            || $rate < 0
            || $rate > 100
            || ! preg_match('/^[A-Z0-9-]{2,12}$/', $prefix)
            || ! preg_match('/^[A-Z0-9-]{2,12}$/', $purchasePrefix)) {
            $this->siteContextService->flash(
                ('راجع اسم المنشأة ورقمها الضريبي ومعدل الضريبة وبادئات '
                    .'الترقيم. رقم VAT يجب ')
                    .'أن يتكون من 15 رقمًا.'
            );
            $this->travelBookingService->redirect('/admin/accounting?view=settings');
        }

        $q = $connection->table('accounting_settings')
            ->where('id', 1)
            ->update([
                'seller_name' => $name,
                'seller_vat_number' => $vat,
                'commercial_registration' => $cr,
                'seller_address' => $address,
                'seller_address_en' => $addressEn,
                'seller_city' => $city,
                'seller_city_en' => $cityEn,
                'country' => $country,
                'standard_vat_rate' => number_format((float) $rate, 2, '.', ''),
                'invoice_prefix' => $prefix,
                'purchase_prefix' => $purchasePrefix,
            ]);
        $this->adminToolsService->adminAudit('accounting', 'settings', 'تحديث إعدادات الفواتير والضريبة');
        $this->siteContextService->flash('تم حفظ بيانات المنشأة والضريبة.');
        $this->travelBookingService->redirect('/admin/accounting?view=settings');
        
    }

    public function saveInvoice(): never
    {
        $connection = $this->connection;
        $type = (string) ($this->request->post('invoice_type') ?? 'sales');
        $category = (string) ($this->request->post('document_category') ?? 'tax');
        $date = (string) ($this->request->post('issue_date') ?? '');
        $termsDays = 0;
        $dueDate = $this->siteContextService->validDate($date) ? $date : '';
        $counterparty = trim((string) ($this->request->post('counterparty_name') ?? ''));
        $counterVat = preg_replace(
            '/\s+/',
            '',
            (string) ($this->request->post('counterparty_vat_number') ?? '')
        );
        $counterAddress = trim((string) ($this->request->post('counterparty_address') ?? ''));
        $reference = trim((string) ($this->request->post('counterparty_reference') ?? ''));
        $notes = trim((string) ($this->request->post('notes') ?? ''));
        $bookingId = (int) ($this->request->post('booking_id') ?? 0);
        $issueReceipt = ($this->request->post('issue_receipt') ?? '') === '1';
        $receiptCashAccountId = filter_var(
            $this->request->post('receipt_cash_account_id') ?? null,
            FILTER_VALIDATE_INT
        );
        $supplierName = trim((string) ($this->request->post('supplier_name') ?? ''));
        $settings = $this->adminInvoicingService->accountingInvoiceSettings();
        if (! in_array($type, ['sales', 'purchase'], true)
            || ! $this->siteContextService->validDate($date)
            || $dueDate === ''
            || mb_strlen($counterparty) < 2
            || mb_strlen($counterparty) > 190
            || $counterVat !== '' && ! preg_match('/^\d{15}$/', $counterVat)
            || mb_strlen($counterAddress) > 250
            || mb_strlen($reference) > 80
            || mb_strlen($notes) > 2000
            || mb_strlen($supplierName) > 190
            || ! preg_match('/^\d{15}$/', (string) $settings['seller_vat_number'])
            || mb_strlen((string) $settings['seller_name']) < 2) {
            $this->siteContextService->flash(
                'أكمل بيانات المنشأة والفاتورة والطرف المقابل وتأكد من صحة المبلغ.'
            );
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        if ($this->adminAccountingControlsService->accountingDateIsClosed($date)) {
            $this->siteContextService->flash('لا يمكن إصدار فاتورة داخل فترة مقفلة. افتح الفترة المحاسبية أولًا.');
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        if ($type === 'purchase') {
            $category = 'purchase';
        } elseif (! in_array($category, ['tax', 'simplified'], true)) {
            $category = 'tax';
        }
        if ($type === 'purchase' && $bookingId > 0) {
            $this->siteContextService->flash('اربط الحجز بفواتير المبيعات فقط.');
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        if ($issueReceipt && ($type !== 'sales' || $receiptCashAccountId === false || $receiptCashAccountId < 1)) {
            $this->siteContextService->flash('اختر حساب صندوق أو بنك صالحًا لإصدار سند القبض.');
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        $autoCommission = ($this->request->post('auto_commission') ?? '') === '1';
        $commissionSnapshot = null;
        $booking = null;
        $invoiceLines = [];
        $netTotal = 0.0;
        $vatTotal = 0.0;
        $standardRate = (float) $settings['standard_vat_rate'];
        $accountIds = [];
        if ($autoCommission) {
            if ($type !== 'sales' || $bookingId < 1 || mb_strlen($supplierName) < 2) {
                $this->siteContextService->flash('للاحتساب التلقائي اختر حجزًا وأدخل اسم شركة الطيران أو الفندق.');
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }

            $bq = $connection->table('bookings as b')
                ->join('offers as o', 'o.id', '=', 'b.offer_id')
                ->selectRaw('b.*,o.title,o.kind,o.flight_details as offer_flight_details')
                ->where('b.id', $bookingId)
                ->whereIn('b.status', ['paid', 'paid_demo', 'company_credit'])
                ->whereRaw(('NOT EXISTS(SELECT 1 FROM accounting_invoices i WHERE '
                                    .'i.booking_id=b.id)'))
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $booking = $bq->first(null, false);
            if (! $booking) {
                $this->siteContextService->flash(
                    'الحجز غير موجود أو سبق إصدار فاتورته أو لا يمكن فوترته بهذه الحالة.'
                );
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            $kind = (string) $booking['kind'];
            if (! in_array($kind, ['flight', 'hotel'], true)) {
                $this->siteContextService->flash('نوع الخدمة في هذا الحجز لا يدعم قواعد العمولة.');
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            $bookingSupplier = $this->adminInvoicingService->accountingInvoiceBookingSupplier($booking);
            if (! $this->adminInvoicingService->accountingSupplierNamesMatch($bookingSupplier, $supplierName)) {
                $this->siteContextService->flash(
                    'المورد المختار غير مطابق للمورد الموجود في التذكرة أو الفندق. اختر المورد الصحيح، '
                        .'وأضفه في قواعد العمولات إذا لم يكن مضافًا.'
                );
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            $rule = $this->adminInvoicingService->accountingCommissionRuleFor($kind, $supplierName);
            if (! $rule || $rule['supplier_name'] === null
                || mb_strtolower(trim((string) $rule['supplier_name'])) !== mb_strtolower($supplierName)) {
                $this->siteContextService->flash(
                    ('لا توجد قاعدة عمولة نشطة لهذا المورد تحديدًا. أضف المورد في صفحة العمولات '
                        .'ثم أعد إصدار الفاتورة.')
                );
                $this->travelBookingService->redirect('/admin/accounting?view=commissions');
            }
            $gross = round((float) $booking['total'], 2);
            $commissionGross = round($gross * ((float) $rule['commission_percent'] / 100), 2);
            $supplierGross = round($gross - $commissionGross, 2);
            $commissionNet = $standardRate > 0 ? round($commissionGross / (1 + $standardRate / 100), 2) :
                $commissionGross;
            $commissionVat = round($commissionGross - $commissionNet, 2);
            if ($gross <= 0 || $commissionNet <= 0 || $supplierGross <= 0) {
                $this->siteContextService->flash('قيمة الحجز أو توزيع العمولة غير صالح.');
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            $supplierAccount = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '2200', '22%');
            $revenueAccount = $this->adminInvoicingService->accountingInvoiceLeaf(
                $connection,
                $kind === 'hotel' ? '4200' : '4100',
                $kind === 'hotel' ? '42%' : '41%'
            );
            $invoiceLines = [
                [
                    'description' => 'حصة المورد عن الحجز '.$booking['reference_code'],
                    'quantity' => '1.000',
                    'unit_price' => number_format($supplierGross, 2, '.', ''),
                    'account_id' => $supplierAccount,
                    'cost_center_id' => null,
                    'tax_category' => 'exempt',
                    'tax_rate' => '0.00',
                    'net_amount' => number_format($supplierGross, 2, '.', ''),
                    'vat_amount' => '0.00',
                    'line_total' => number_format($supplierGross, 2, '.', ''),
                ],
                [
                    'description' => 'عمولة وجهة عن الحجز '.$booking['reference_code'],
                    'quantity' => '1.000',
                    'unit_price' => number_format($commissionNet, 2, '.', ''),
                    'account_id' => $revenueAccount,
                    'cost_center_id' => null,
                    'tax_category' => $standardRate > 0 ? 'standard' : 'zero',
                    'tax_rate' => number_format($standardRate, 2, '.', ''),
                    'net_amount' => number_format($commissionNet, 2, '.', ''),
                    'vat_amount' => number_format($commissionVat, 2, '.', ''),
                    'line_total' => number_format($commissionGross, 2, '.', ''),
                ],
            ];
            $accountIds = [$supplierAccount, $revenueAccount];
            $netTotal = $supplierGross + $commissionNet;
            $vatTotal = $commissionVat;
            $commissionSnapshot = [
                'service_kind' => $kind,
                'commission_percent' => (float) $rule['commission_percent'],
                'supplier_payable_total' => $supplierGross,
                'platform_commission_net' => $commissionNet,
                'platform_commission_vat' => $commissionVat,
            ];
        } else {
            $input = $this->request->post('lines') ?? [];
            if (! is_array($input)) {
                $input = [];
            }
            $descriptions = $input['description'] ?? [];
            $quantities = $input['quantity'] ?? [];
            $prices = $input['unit_price'] ?? [];
            $accounts = $input['account_id'] ?? [];
            $categories = $input['tax_category'] ?? [];
            $centers = $input['cost_center_id'] ?? [];
            if (! is_array($centers)) {
                $centers = [];
            }
            if (! is_array($descriptions) || count($descriptions) < 1
                || count($descriptions) > 50
                || ! is_array($quantities)
                || ! is_array($prices)
                || ! is_array($accounts)
                || ! is_array($categories)) {
                $this->siteContextService->flash('أضف من بند إلى 50 بندًا للفاتورة.');
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            foreach ($descriptions as $i => $rawDescription) {
                $description = trim((string) $rawDescription);
                $qty = filter_var($quantities[$i] ?? null, FILTER_VALIDATE_FLOAT);
                $unit = filter_var($prices[$i] ?? null, FILTER_VALIDATE_FLOAT);
                $accountId = filter_var($accounts[$i] ?? null, FILTER_VALIDATE_INT);
                $taxCategory = (string) ($categories[$i] ?? 'standard');
                $centerRaw = filter_var($centers[$i] ?? 0, FILTER_VALIDATE_INT);
                $center = $centerRaw ? (int) $centerRaw : null;
                if ($description === '' && ($qty === false || $qty === null)
                    && ($unit === false || $unit === null)) {
                    continue;
                }
                if (mb_strlen($description) < 2 || mb_strlen($description) > 250
                    || $qty === false
                    || $qty <= 0
                    || $qty > 100000
                    || $unit === false
                    || $unit < 0
                    || $unit > 999999999
                    || ! $accountId
                    || ! in_array($taxCategory, ['standard', 'zero', 'exempt'], true)) {
                    $this->siteContextService->flash('راجع بيانات بنود الفاتورة وكمياتها وأسعارها.');
                    $this->travelBookingService->redirect('/admin/accounting?view=invoices');
                }
                if ($center) {

                    $cq = $connection->table('accounting_cost_centers')
                        ->selectRaw('1')
                        ->where('id', $center)
                        ->where('active', 1)
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    if (! (array_values($cq->first(null, []))[0] ?? false)) {
                        $this->siteContextService->flash('اختر مركز تكلفة نشطًا لبند الفاتورة.');
                        $this->travelBookingService->redirect('/admin/accounting?view=invoices');
                    }
                }
                $net = round((float) $qty * (float) $unit, 2);
                $rate = $taxCategory === 'standard' ? $standardRate : 0.0;
                $tax = round($net * $rate / 100, 2);
                $accountIds[] = (int) $accountId;
                $invoiceLines[] = [
                    'description' => $description,
                    'quantity' => number_format((float) $qty, 3, '.', ''),
                    'unit_price' => number_format((float) $unit, 2, '.', ''),
                    'account_id' => (int) $accountId,
                    'cost_center_id' => $center,
                    'tax_category' => $taxCategory,
                    'tax_rate' => number_format($rate, 2, '.', ''),
                    'net_amount' => number_format($net, 2, '.', ''),
                    'vat_amount' => number_format($tax, 2, '.', ''),
                    'line_total' => number_format($net + $tax, 2, '.', ''),
                ];
                $netTotal += $net;
                $vatTotal += $tax;
            }
        }
        if (! $invoiceLines) {
            $this->siteContextService->flash('أضف بندًا واحدًا على الأقل.');
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        $uniqueIds = array_values(array_unique($accountIds));
        $accountCondition = $type === 'sales' ?
            "(a.account_type='revenue' OR (a.account_type='liability' AND a.code LIKE '22%'))" :
            "a.account_type='expense'";
        $validAccounts = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->whereIn('a.id', $uniqueIds)
            ->whereRaw($accountCondition)
            ->pluck('a.account_type',
                'a.id')->all();
        if (count($validAccounts) !== count($uniqueIds)) {
            $this->siteContextService->flash(
                $type === 'sales' ? 'اختر حساب إيراد، أو حساب مورد لبند حصة المورد في حجز مرتبط.' :
                    'اختر حسابات مصروفات تفصيلية لبنود الشراء.'
            );
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        $supplierPayableTotal = 0.0;
        foreach ($invoiceLines as $line) {
            if (($validAccounts[$line['account_id']] ?? '') === 'liability') {
                $supplierPayableTotal += (float) $line['net_amount'];
            }
        }
        if ($supplierPayableTotal > 0
            && ($type !== 'sales' || $bookingId < 1 || mb_strlen($supplierName) < 2)) {
            $this->siteContextService->flash(
                ('لإثبات حصة مورد في فاتورة مبيعات، اربطها بحجز وأدخل اسم شركة '
                    .'الطيران أو الفندق.')
            );
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        if ($supplierPayableTotal >= $netTotal && $supplierPayableTotal > 0) {
            $this->siteContextService->flash('يجب أن تتضمن الفاتورة حصة إيراد للمنصة إلى جانب مستحق المورد.');
            $this->travelBookingService->redirect('/admin/accounting?view=invoices');
        }
        $netTotal = round($netTotal, 2);
        $vatTotal = round($vatTotal, 2);
        $grandTotal = round($netTotal + $vatTotal, 2);
        $booking = null;
        if ($bookingId > 0) {
            if (! $booking) {

                $q = $connection->table('bookings as b')
                    ->join('offers as o', 'o.id', '=', 'b.offer_id')
                    ->selectRaw('b.*,o.title,o.kind,o.flight_details as offer_flight_details')
                    ->where('b.id', $bookingId)
                    ->whereIn('b.status', ['paid', 'paid_demo', 'company_credit'])
                    ->whereRaw(('NOT EXISTS (SELECT 1 FROM accounting_invoices ai WHERE '
                                            .'ai.booking_id=b.id)'))
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $booking = $q->first(null, false);
            }
            if (($booking['status'] ?? '') === 'company_credit' && $issueReceipt) {
                $this->siteContextService->flash('اترك تحصيل الفاتورة غير محدد للحجز على الحساب؛ سجل دفعات العميل لاحقًا من تسوية الفاتورة.');
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            if (! $booking) {
                $this->siteContextService->flash(
                    ('الحجز غير موجود أو سبق إصدار فاتورة له أو لا يمكن إصدار '
                        .'فاتورة له بهذه الحالة.')
                );
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            $bookingSupplier = $this->adminInvoicingService->accountingInvoiceBookingSupplier($booking);
            if (! $this->adminInvoicingService->accountingSupplierNamesMatch($bookingSupplier, $supplierName)) {
                $this->siteContextService->flash(
                    'المورد المختار غير مطابق للمورد الموجود في التذكرة أو الفندق. اختر المورد الصحيح، '
                        .'وأضفه في قواعد العمولات إذا لم يكن مضافًا.'
                );
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
            $supplierRule = $this->adminInvoicingService->accountingCommissionRuleFor(
                (string) $booking['kind'],
                $supplierName
            );
            if (! $supplierRule || $supplierRule['supplier_name'] === null
                || ! $this->adminInvoicingService->accountingSupplierNamesMatch(
                    (string) $supplierRule['supplier_name'],
                    $supplierName
                )) {
                $this->siteContextService->flash(
                    'المورد الصحيح غير مضاف في قواعد العمولات النشطة. أضف المورد الصحيح هناك ثم أعد إصدار الفاتورة.'
                );
                $this->travelBookingService->redirect('/admin/accounting?view=commissions');
            }
            if (abs((float) $booking['total'] - $grandTotal) > 0.01) {
                $this->siteContextService->flash(
                    ('إجمالي الفاتورة المرتبطة بالحجز يجب أن يساوي إجمالي الحجز '
                        .'شامل الضريبة.')
                );
                $this->travelBookingService->redirect('/admin/accounting?view=invoices');
            }
        }
        $connection->beginTransaction();
        try {
            $prefix = $type === 'sales' ? $settings['invoice_prefix'] : $settings['purchase_prefix'];
            $sellerName = (string) $settings['seller_name'];
            $sellerVat = (string) $settings['seller_vat_number'];

            $invoiceId = (int) $connection->table('accounting_invoices')
                ->insertGetId([
                    'invoice_type' => $type,
                    'document_category' => $category,
                    'booking_id' => $bookingId ?: null,
                    'issue_date' => $date,
                    'payment_terms_days' => $termsDays,
                    'due_date' => $dueDate,
                    'counterparty_name' => $counterparty,
                    'supplier_name' => $supplierName ?: null,
                    'service_kind' => $commissionSnapshot['service_kind'] ?? null,
                    'commission_percent' => $commissionSnapshot['commission_percent'] ?? null,
                    'supplier_payable_total' => $commissionSnapshot !== null ? number_format($commissionSnapshot['supplier_payable_total'],
                        2, '.', '') : null,
                    'platform_commission_net' => $commissionSnapshot !== null ? number_format($commissionSnapshot['platform_commission_net'],
                        2, '.', '') : null,
                    'platform_commission_vat' => $commissionSnapshot !== null ? number_format($commissionSnapshot['platform_commission_vat'],
                        2, '.', '') : null,
                    'counterparty_vat_number' => $counterVat ?: null,
                    'counterparty_address' => $counterAddress ?: null,
                    'counterparty_reference' => $reference ?: null,
                    'seller_name' => $sellerName,
                    'seller_vat_number' => $sellerVat,
                    'seller_cr_number' => $settings['commercial_registration'] ?: null,
                    'seller_address' => $settings['seller_address'] ?: null,
                    'seller_address_en' => $settings['seller_address_en'] ?: null,
                    'seller_city' => $settings['seller_city'] ?: null,
                    'seller_city_en' => $settings['seller_city_en'] ?: null,
                    'standard_vat_rate' => number_format($standardRate, 2, '.', ''),
                    'net_total' => number_format($netTotal, 2, '.', ''),
                    'vat_total' => number_format($vatTotal, 2, '.', ''),
                    'grand_total' => number_format($grandTotal, 2, '.', ''),
                    'notes' => $notes ?: null,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            $invoiceNumber = $prefix.'-'.date('Y', strtotime($date)).'-'
                .str_pad((string) $invoiceId, 7, '0', STR_PAD_LEFT);
            $connection->table('accounting_invoices')
                ->where('id', $invoiceId)
                ->update([
                    'invoice_number' => $invoiceNumber,
                ]);

            foreach ($invoiceLines as $i => $line) {
                $ins = $connection->table('accounting_invoice_lines')
                    ->insert([
                        'invoice_id' => $invoiceId,
                        'line_number' => $i + 1,
                        'description' => $line['description'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'account_id' => $line['account_id'],
                        'cost_center_id' => $line['cost_center_id'],
                        'tax_category' => $line['tax_category'],
                        'tax_rate' => $line['tax_rate'],
                        'net_amount' => $line['net_amount'],
                        'vat_amount' => $line['vat_amount'],
                        'line_total' => $line['line_total'],
                    ]);
            }
            if ($booking && in_array($booking['status'], ['paid', 'paid_demo'], true)) {

                $old = $connection->table('accounting_entries')
                    ->select('id')
                    ->where('source_type', 'booking')
                    ->where('source_id', (string) $bookingId)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                foreach ($old->map(static fn (array $row) => array_values($row)[0])->all() as $oldId) {
                    $connection->table('accounting_lines')
                        ->where('entry_id', $oldId)
                        ->delete();
                    $connection->table('accounting_entries')
                        ->where('id', $oldId)
                        ->delete();
                }
            }
            $entryId = $this->adminInvoicingService->accountingPostInvoiceJournal(
                $connection,
                $invoiceId,
                $invoiceNumber,
                $type,
                $date,
                $counterparty,
                $invoiceLines,
                $netTotal,
                $vatTotal,
                $grandTotal
            );
            $connection->table('accounting_invoices')
                ->where('id', $invoiceId)
                ->update([
                    'journal_entry_id' => $entryId,
                ]);
            if ($issueReceipt) {
                $this->accountingPostInvoiceReceipt(
                    $invoiceId,
                    (int) $receiptCashAccountId,
                    $date,
                    (string) ($this->request->post('receipt_payment_method') ?? 'cash')
                );
            }
            $linkedVoucherId = $issueReceipt
                ? (int) $connection->table('accounting_vouchers')
                    ->where('invoice_id', $invoiceId)
                    ->where('voucher_type', 'receipt')
                    ->orderByDesc('id')
                    ->value('id')
                : null;
            $this->adminToolsService->adminAudit(
                'accounting_invoice',
                (string) $invoiceId,
                ($type === 'sales' ? 'إصدار فاتورة مبيعات ' : 'تسجيل فاتورة مشتريات ')
                    .$invoiceNumber
            );
            $this->accountingAttachmentService->storeFromRequest($connection, $this->request, [
                'entry_id' => $entryId,
                'invoice_id' => $invoiceId,
                'voucher_id' => $linkedVoucherId,
            ]);
            $connection->commit();
            if ($booking && ($booking['status'] ?? '') === 'company_credit' && $type === 'sales') {
                $this->bookingLifecycleService->bookingCompanyCreditExtras($bookingId);
            }
            $invoiceSlug = $this->customerTaxInvoiceService->ensureInvoiceSlug($invoiceId, $bookingId ?: null);
            $this->siteContextService->flash(
                'تم إصدار الفاتورة '.$invoiceNumber
                    .' وترحيل قيدها المحاسبي.'
                    .($issueReceipt ? ' وإصدار سند القبض وقيد التحصيل.' : '')
            );
            $this->travelBookingService->redirect('/admin/accounting?view=invoices&invoice_slug='.$invoiceSlug);
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            $connection->rollBack();
            throw $e;
        }
    }

    public function accountingInvoicesRender(): array
    {
        $panels = [];
        $adjustmentId = $this->siteContextService->queryId(
            'accounting_invoice_adjustments', 'adjustment_id'
        );
        if ($adjustmentId > 0) {
            array_push($panels, ...$this->adminInvoicingService->accountingRenderAdjustmentDocument($adjustmentId));

            return $panels;
        }
        $slug = (string) ($this->request->query('invoice_slug') ?? '');
        $id = preg_match('/^[a-f0-9]{48}$/D', $slug)
            ? (int) ($this->connection->table('public_invoice_links')->where('public_slug', $slug)->value('invoice_id') ?? 0)
            : 0;
        $id = $id ?: $this->siteContextService->queryId('accounting_invoices', 'invoice_id');
        if ($id > 0) {
            array_push($panels, ...$this->adminInvoicingService->accountingRenderInvoiceDocument($id));

            return $panels;
        }
        $settings = $this->adminInvoicingService->accountingInvoiceSettings();
        $commissionClientRules = [
            'flight' => ['default' => null, 'suppliers' => []],
            'hotel' => ['default' => null, 'suppliers' => []],
        ];
        $commissionSupplierOptions = ['flight' => [], 'hotel' => []];
        $commissionInactiveSuppliers = ['flight' => [], 'hotel' => []];
        $commissionConfiguredRates = ['flight' => [], 'hotel' => []];
        foreach ($this->adminInvoicingService->accountingCommissionRules() as $commissionRule) {
            $kind = $commissionRule['service_kind'];
            if ($commissionRule['supplier_name'] !== null) {
                $configuredName = trim((string) $commissionRule['supplier_name']);
                if ($configuredName !== '') {
                    $commissionConfiguredRates[$kind][mb_strtolower($configuredName)] =
                        (float) $commissionRule['commission_percent'];
                }
            }
            if (! $commissionRule['active']) {
                if ($commissionRule['supplier_name'] !== null) {
                    $inactiveName = trim((string) $commissionRule['supplier_name']);
                    if ($inactiveName !== '') {
                        $commissionInactiveSuppliers[$kind][] = [
                            'name' => $inactiveName,
                            'rate' => (float) $commissionRule['commission_percent'],
                        ];
                    }
                }
                continue;
            }
            if ($commissionRule['supplier_name'] === null) {
                $commissionClientRules[$kind]['default'] = (float) $commissionRule['commission_percent'];
            } else {
                $supplierName = trim((string) $commissionRule['supplier_name']);
                if ($supplierName !== '') {
                    $alreadyListed = false;
                    foreach ($commissionSupplierOptions[$kind] as $listedSupplier) {
                        if ($this->adminInvoicingService->accountingSupplierNamesMatch(
                            $listedSupplier['name'],
                            $supplierName
                        )) {
                            $alreadyListed = true;
                            break;
                        }
                    }
                    if (! $alreadyListed) {
                        $commissionClientRules[$kind]['suppliers'][mb_strtolower($supplierName)] = (float) $commissionRule['commission_percent'];
                        $commissionSupplierOptions[$kind][mb_strtolower($supplierName)] = [
                            'name' => $supplierName,
                            'commission_percent' => (float) $commissionRule['commission_percent'],
                        ];
                    }
                }
            }
        }
        $queue = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->select('b.id', 'b.reference_code', 'b.total', 'b.contact_name', 'b.status', 'o.title', 'o.kind',
                'b.flight_details as booking_flight_details', 'o.flight_details as offer_flight_details')
            ->whereIn('b.status', ['paid', 'paid_demo', 'company_credit'])
            ->whereRaw(('NOT EXISTS(SELECT 1 FROM accounting_invoices i WHERE '
                            .'i.booking_id=b.id)'))
            ->orderByRaw('b.id DESC')
            ->limit(100)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $queue = $queue->map(function (array $booking): array {
            $booking['supplier_name'] = $this->adminInvoicingService->accountingInvoiceBookingSupplier($booking);

            return $booking;
        });
        $selectedBookingId = $this->siteContextService->queryId('bookings', 'booking_id');
        $selectedBooking = $queue->first(static fn (array $booking): bool =>
            (int) $booking['id'] === $selectedBookingId);
        if (! $selectedBooking && $selectedBookingId > 0) {
            $selectedBooking = $this->connection->table('bookings as b')
                ->join('offers as o', 'o.id', '=', 'b.offer_id')
                ->select('b.id', 'b.flight_details as booking_flight_details',
                    'o.flight_details as offer_flight_details', 'o.kind', 'o.title')
                ->where('b.id', $selectedBookingId)
                ->first();
            $selectedBooking = $selectedBooking ? (array) $selectedBooking : null;
            if ($selectedBooking) {
                $selectedBooking['supplier_name'] = $this->adminInvoicingService
                    ->accountingInvoiceBookingSupplier($selectedBooking);
            }
        }
        $responseData = [];
        $responseData['box'] = ['queue' => $queue ?? null];
        foreach ($queue as $booking) {
            $responseData['booking-rows1'][] = [
                'booking' => $booking ?? null,
                'travelBookingService' => $this->travelBookingService,
                'siteContextService' => $this->siteContextService,
            ];
        }
        $responseData['box-2'] = [
            'queue' => $queue ?? null,
            'settings' => $settings ?? null,
            'commissionClientRules' => $commissionClientRules ?? null,
            'commissionSupplierOptions' => $commissionSupplierOptions ?? null,
            'commissionInactiveSuppliers' => $commissionInactiveSuppliers ?? null,
            'commissionConfiguredRates' => $commissionConfiguredRates ?? null,
            'selectedBookingId' => $selectedBookingId,
            'selectedBookingSupplier' => (string) ($selectedBooking['supplier_name'] ?? ''),
            'selectedBookingKind' => (string) ($selectedBooking['kind'] ?? ''),
            'siteContextService' => $this->siteContextService,
            'adminInvoicingService' => $this->adminInvoicingService,
            'input' => $this->request,
            'adminAccountingControlsService' => $this->adminAccountingControlsService,
            'adminAccountingService' => $this->adminAccountingService,
        ];
        $panels[] = $this->views->make(
            'admin.accounting-invoice-post.accounting-invoices-render.panel',
            ['sections' => $responseData ?? []],
        );
        $q = $this->connection->table('accounting_invoices as i')
            ->leftJoin('bookings as b', 'b.id', '=', 'i.booking_id')
            ->leftJoin('offers as o', 'o.id', '=', 'b.offer_id')
            ->select('i.id', 'i.invoice_number', 'i.invoice_type', 'i.issue_date', 'i.due_date',
                'i.counterparty_name', 'i.supplier_name', 'i.booking_id', 'i.net_total', 'i.vat_total',
                'i.grand_total', 'b.flight_details as booking_flight_details',
                'o.flight_details as offer_flight_details', 'o.kind', 'o.title')
            ->orderByRaw('i.id DESC')
            ->limit(300)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $q = $q->map(function (array $invoice): array {
            if (trim((string) ($invoice['supplier_name'] ?? '')) === '' && (int) ($invoice['booking_id'] ?? 0) > 0) {
                $invoice['supplier_name'] = $this->adminInvoicingService->accountingInvoiceBookingSupplier($invoice);
            }
            $invoice['public_slug'] = $this->customerTaxInvoiceService->ensureInvoiceSlug((int) $invoice['id']);

            return $invoice;
        });
        $responseData = [];
        $responseData['box-3'] = ['q' => $q ?? null];
        foreach ($q as $invoice) {
            $responseData['invoice-rows1'][] = [
                'invoice' => $invoice ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['tr'] = ['q' => $q ?? null];
        $panels[] = $this->views->make(
            'admin.accounting-invoice-post.accounting-invoices-render.panel-2',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function accountingPostInvoiceReceipt(
        int $invoiceId,
        int $cashAccountId,
        string $date,
        string $paymentMethod = 'cash'
    ): void
    {
        if (! in_array($paymentMethod, ['cash', 'bank_transfer', 'cheque', 'card', 'electronic', 'other'], true)) {
            throw new \DomainException('اختر طريقة قبض صحيحة.');
        }
        $connection = $this->connection;
        $ownTransaction = ! $connection->transactionLevel();
        if ($ownTransaction) {
            $connection->beginTransaction();
        }
        try {
            $q = $connection->table('accounting_invoices')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $invoice = $q->first(null, false);
            if (! $invoice || $invoice['invoice_type'] !== 'sales') {
                throw new \DomainException('سند القبض الاختياري متاح لفاتورة المبيعات فقط.');
            }
            if ($connection->table('accounting_invoice_settlements')
                ->where('invoice_id', $invoiceId)
                ->where('settlement_kind', 'receipt')
                ->exists()) {
                throw new \DomainException('سبق تسجيل سند قبض لهذه الفاتورة.');
            }
            if (! $this->siteContextService->validDate($date)) {
                throw new \DomainException('تاريخ سند القبض غير صالح.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $amount = round((float) $invoice['grand_total'], 2);
            $balance = $this->adminAccountingControlsService->accountingInvoiceBalance($connection, $invoiceId, true);
            if ($amount <= 0 || $balance + 0.001 < $amount) {
                throw new \DomainException('تعذر تحصيل إجمالي الفاتورة؛ راجع التسويات المسجلة عليها.');
            }

            $cashCheck = $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                ->where('a.id', $cashAccountId)
                ->where('a.active', 1)
                ->where('h.is_group', 0)
                ->where('a.account_type', 'asset')
                ->whereRaw('a.code LIKE \'11%\'')
                ->exists();
            if (! $cashCheck) {
                throw new \DomainException('اختر حساب صندوق أو بنك تفصيليًا ونشطًا.');
            }

            $receivable = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '1200', '12%');
            $entry = (int) $connection->table('accounting_entries')->insertGetId([
                'entry_date' => $date,
                'description' => 'تحصيل فاتورة '.$invoice['invoice_number'],
                'source_type' => 'settlement',
                'source_id' => 'inv-'.$invoiceId.'-issue-'.bin2hex(random_bytes(6)),
                'supplier' => $invoice['counterparty_name'],
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
            $value = number_format($amount, 2, '.', '');
            $connection->table('accounting_lines')->insert([
                [
                    'entry_id' => $entry,
                    'account_id' => $cashAccountId,
                    'debit' => $value,
                    'credit' => '0.00',
                ],
                [
                    'entry_id' => $entry,
                    'account_id' => $receivable,
                    'debit' => '0.00',
                    'credit' => $value,
                ],
            ]);
            $desc = AccountingVoucherRegistry::invoiceSettlementDescription(
                $invoice, 'receipt', $amount, $paymentMethod, $invoice['invoice_number'] ?? null,
            );
            $descEn = AccountingVoucherRegistry::invoiceSettlementDescription(
                $invoice, 'receipt', $amount, $paymentMethod, $invoice['invoice_number'] ?? null, 'en',
            );
            $connection->table('accounting_entries')->where('id', $entry)->update([
                'description' => $desc, 'description_en' => $descEn,
            ]);
            $connection->table('accounting_lines')->where('entry_id', $entry)->update([
                'line_description' => $desc, 'line_description_en' => $descEn,
            ]);
            $connection->table('accounting_invoice_settlements')->insert([
                'invoice_id' => $invoiceId,
                'settlement_kind' => 'receipt',
                'settlement_date' => $date,
                'amount' => $value,
                'cash_account_id' => $cashAccountId,
                'entry_id' => $entry,
                'booking_id' => $invoice['booking_id'] ?: null,
                'reference' => $invoice['invoice_number'],
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
            AccountingVoucherRegistry::record($connection, [
                'voucher_type' => 'receipt',
                'voucher_date' => $date,
                'party_name' => $invoice['counterparty_name'],
                'description' => $desc,
                'description_en' => $descEn,
                'amount' => $amount,
                'currency_code' => 'SAR',
                'payment_method' => $paymentMethod,
                'cash_account_id' => $cashAccountId,
                'invoice_id' => $invoiceId,
                'entry_id' => $entry,
                'external_reference' => $invoice['invoice_number'],
                'source_kind' => 'settlement',
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
            $this->adminToolsService->adminAudit(
                'accounting_invoice',
                (string) $invoiceId,
                'إصدار سند قبض وتحصيل فاتورة '.$invoice['invoice_number']
            );
            if ($ownTransaction) {
                $connection->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTransaction && $connection->transactionLevel()) {
                $connection->rollBack();
            }
            throw $e;
        }
    }

    public function accountingPostInvoicePayment(
        int $bookingId,
        float $gatewayFee = 0.0,
        ?int $cashAccountId = null,
        ?string $paymentDate = null,
        ?string $providerReference = null,
        bool $issueReceipt = false,
    ): void {
        // Invoice collection must be explicitly requested on the invoice form.
        if (! $issueReceipt) {
            return;
        }
        $connection = $this->connection;

        $q = $connection->table('accounting_invoices')
            ->where('booking_id', $bookingId)
            ->where('invoice_type', 'sales')
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $invoice = $q->first(null, false);
        if (! $invoice) {
            return;
        }

        $q = $connection->table('accounting_entries')
            ->select('id')
            ->where('source_type', 'booking')
            ->where('source_id', (string) $bookingId)
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false)) {
            return;
        }
        $ownTransaction = ! $connection->transactionLevel();
        if ($ownTransaction) {
            $connection->beginTransaction();
        }
        try {
            $amount = (float) $invoice['grand_total'];
            if (! is_finite($gatewayFee) || $gatewayFee < 0 || $gatewayFee > $amount
                || $providerReference !== null && mb_strlen($providerReference) > 100) {
                throw new \DomainException('عمولة بوابة الدفع أو مرجع العملية غير صالح.');
            }
            $cash = $cashAccountId ?: $this->adminInvoicingService->accountingInvoiceLeaf($connection, '1100',
                '11%');

            $cashCheck = $connection->table('accounting_accounts as a')
                ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
                ->selectRaw('1')
                ->where('a.id', $cash)
                ->where('a.active', 1)
                ->where('h.is_group', 0)
                ->where('a.account_type', 'asset')
                ->whereRaw('a.code LIKE \'11%\'')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (array_values($cashCheck->first(null, []))[0] ?? false)) {
                throw new \DomainException('حساب التحصيل يجب أن يكون حساب بنك أو صندوق تفصيليًا نشطًا.');
            }
            $ar = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '1200', '12%');
            $date = $paymentDate ?: $invoice['issue_date'];
            if (! $this->siteContextService->validDate($date)) {
                throw new \DomainException('تاريخ التحصيل غير صالح.');
            }
            $this->adminAccountingControlsService->accountingAssertOpenDate($date);
            $entry = (int) $connection->table('accounting_entries')
                ->insertGetId([
                    'entry_date' => $date,
                    'description' => 'تحصيل فاتورة '.$invoice['invoice_number'],
                    'source_type' => 'booking',
                    'source_id' => (string) $bookingId,
                    'supplier' => $invoice['counterparty_name'],
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            if ($gatewayFee > 0) {
                $feeAccount = $this->adminInvoicingService->accountingInvoiceLeaf($connection, '5300', '53%');
                $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => number_format($amount - $gatewayFee, 2, '.', ''),
                            'credit' => 0,
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $feeAccount,
                            'debit' => number_format($gatewayFee, 2, '.', ''),
                            'credit' => 0,
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $ar,
                            'debit' => 0,
                            'credit' => number_format($amount, 2, '.', ''),
                        ],
                    ]);
            } else {
                $connection->table('accounting_lines')
                    ->insert([
                        [
                            'entry_id' => $entry,
                            'account_id' => $cash,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'entry_id' => $entry,
                            'account_id' => $ar,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ]);
            }
            $paymentMethod = 'electronic';
            $desc = AccountingVoucherRegistry::invoiceSettlementDescription(
                $invoice, 'receipt', $amount, $paymentMethod, $providerReference,
            );
            $descEn = AccountingVoucherRegistry::invoiceSettlementDescription(
                $invoice, 'receipt', $amount, $paymentMethod, $providerReference, 'en',
            );
            $connection->table('accounting_entries')->where('id', $entry)->update([
                'description' => $desc, 'description_en' => $descEn,
            ]);
            $connection->table('accounting_lines')->where('entry_id', $entry)->update([
                'line_description' => $desc, 'line_description_en' => $descEn,
            ]);
            $connection->table('accounting_invoice_settlements')
                ->insert([
                    'invoice_id' => $invoice['id'],
                    'settlement_kind' => 'receipt',
                    'settlement_date' => $date,
                    'amount' => number_format($amount, 2, '.', ''),
                    'cash_account_id' => $cash,
                    'entry_id' => $entry,
                    'booking_id' => $bookingId,
                    'reference' => $providerReference ?: null,
                    'created_by' => $this->adminAccountingService->accountingActor(),
                ]);
            AccountingVoucherRegistry::record($connection, [
                'voucher_type' => 'receipt',
                'voucher_date' => $date,
                'party_name' => $invoice['counterparty_name'],
                'description' => $desc,
                'description_en' => $descEn,
                'amount' => $amount,
                'currency_code' => 'SAR',
                'payment_method' => $paymentMethod,
                'cash_account_id' => $cash,
                'invoice_id' => (int) $invoice['id'],
                'entry_id' => $entry,
                'external_reference' => $providerReference,
                'source_kind' => 'booking',
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);
            if ($ownTransaction) {
                $connection->commit();
            }
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            if ($ownTransaction && $connection->transactionLevel()) {
                $connection->rollBack();
            }
            throw $e;
        }
    }
}
