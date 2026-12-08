<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class AdminInvoicingService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingService $adminAccountingService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly CustomerTaxInvoiceService $customerTaxInvoiceService,
        private readonly BookingSupplierResolverService $bookingSupplierResolverService,
        private readonly AccountingAttachmentService $accountingAttachmentService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function accountingCommissionRuleFor(string $kind, string $supplier): ?array
    {

        $q = $this->connection->table('accounting_commission_rules')
            ->select('id', 'service_kind', 'supplier_name', 'commission_percent')
            ->where('service_kind', $kind)
            ->where('active', 1)
            ->whereRaw('supplier_name IS NOT NULL')
            ->whereRaw('LOWER(TRIM(supplier_name))=LOWER(TRIM(?))', [$supplier])
            ->orderByRaw('id DESC')
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rule = $q->first(null, false);
        if ($rule) {
            return $rule;
        }

        $q = $this->connection->table('accounting_commission_rules')
            ->select('id', 'service_kind', 'supplier_name', 'commission_percent')
            ->where('service_kind', $kind)
            ->where('active', 1)
            ->whereRaw('supplier_name IS NULL')
            ->orderByRaw('id DESC')
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rule = $q->first(null, false);

        return $rule ?: null;
    }

    public function accountingCommissionRules(): array
    {
        return $this->connection->table('accounting_commission_rules')
            ->orderByRaw('service_kind,supplier_name IS NOT NULL,supplier_name,id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)->all();
    }

    public function accountingCommissionsRender(string $from, string $to): array
    {
        $panels = [];
        $rules = $this->accountingCommissionRules();
        $defaults = ['flight' => null, 'hotel' => null];
        foreach ($rules as $rule) {
            if ($rule['supplier_name'] === null) {
                $defaults[$rule['service_kind']] = $rule;
            }
        }
        $responseData = [];
        $responseData['box'] = true;
        foreach (['flight' => 'الطيران', 'hotel' => 'الفنادق'] as $kind => $label) {
            $rule = $defaults[$kind];
            $responseData['label-rows1'][] = [
                'siteContextService' => $this->siteContextService,
                'kind' => $kind ?? null,
                'label' => $label ?? null,
                'rule' => $rule ?? null,
            ];
        }
        $responseData['box-2'] = [
            'siteContextService' => $this->siteContextService,
            'rules' => $rules ?? null,
        ];
        $panels[] = $this->views->make(
            'admin.invoicing.accounting-commissions-render.panel',
            ['sections' => $responseData ?? []],
        );

        $q = $this->connection->table('accounting_invoices as i')
            ->select('i.invoice_number', 'i.issue_date', 'i.service_kind', 'i.supplier_name',
                'i.commission_percent', 'i.supplier_payable_total', 'i.platform_commission_net',
                'i.platform_commission_vat', 'i.grand_total')
            ->whereRaw('i.invoice_type=\'sales\' AND i.service_kind IS NOT NULL AND '
            .'i.issue_date BETWEEN ? AND ?', [$from, $to])
            ->orderByRaw('i.issue_date DESC,i.id DESC')
            ->limit(500)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $rows = $q->all();
        $sumSupplier = 0.0;
        $sumCommission = 0.0;
        $sumVat = 0.0;
        foreach ($rows as $r) {
            $sumSupplier += (float) $r['supplier_payable_total'];
            $sumCommission += (float) $r['platform_commission_net'];
            $sumVat += (float) $r['platform_commission_vat'];
        }
        $responseData = [];
        $responseData['admin-stats'] = [
            'travelBookingService' => $this->travelBookingService,
            'sumCommission' => $sumCommission ?? null,
            'sumVat' => $sumVat ?? null,
            'sumSupplier' => $sumSupplier ?? null,
            'rows' => $rows ?? null,
        ];
        foreach ($rows as $r) {
            $responseData['r-rows1'][] = [
                'r' => $r ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['tr-3'] = ['rows' => $rows ?? null];
        $panels[] = $this->views->make(
            'admin.invoicing.accounting-commissions-render.panel-2',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function accountingInvoiceAccountOptions(): string
    {
        $viewData = [];
        $viewData['option'] = true;
        foreach ($this->adminAccountingService->accountingPostableAccounts() as $a) {
            if (in_array($a['account_type'], ['revenue', 'expense'], true)
                || $a['account_type'] === 'liability'
                    && str_starts_with((string) $a['code'], '22')) {
                $viewData['a-rows1'][] = ['a' => $a ?? null];
            }
        }

        return $this->views->make(
            'admin.invoicing.accounting-invoice-account-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingInvoiceBookingSupplier(array $booking): string
    {
        return $this->bookingSupplierResolverService->resolve($booking);
    }

    public function accountingSupplierNamesMatch(string $expected, string $selected): bool
    {
        $normalize = static function (string $value): string {
            $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', trim($value)) ?? trim($value);
            $value = strtr($value, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي']);
            $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

            return mb_strtolower(trim($value));
        };

        $expected = $normalize($expected);

        return $expected !== '' && $expected === $normalize($selected);
    }

    public function accountingInvoiceBookingOptions(): string
    {
        $q = $this->connection->table('bookings as b')
            ->join('offers as o', 'o.id', '=', 'b.offer_id')
            ->select('b.id', 'b.reference_code', 'b.total', 'b.contact_name', 'b.contact_email', 'o.title',
                'o.kind', 'b.flight_details as booking_flight_details', 'o.flight_details as offer_flight_details')
            ->whereIn('b.status', ['paid', 'paid_demo', 'company_credit'])
            ->whereRaw(('NOT EXISTS (SELECT 1 FROM accounting_invoices ai WHERE '
                .'ai.booking_id=b.id)'))
            ->orderByRaw('b.id DESC')
            ->limit(300)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $q = $q->map(function (array $row): array {
            $row['supplier_name'] = $this->accountingInvoiceBookingSupplier($row);

            return $row;
        });
        $selected = $this->siteContextService->queryId('bookings', 'booking_id');
        $viewData = [];
        $viewData['option'] = true;
        foreach ($q as $row) {
            $viewData['row-rows1'][] = [
                'row' => $row ?? null,
                'selected' => $selected ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }

        return $this->views->make(
            'admin.invoicing.accounting-invoice-booking-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingInvoiceLeaf(ConnectionInterface $connection, string $exact, string $prefix): int
    {

        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->select('a.id')
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->where('a.code', $exact)
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $id = (array_values($q->first(null, []))[0] ?? false);
        if ($id) {
            return (int) $id;
        }

        $q = $connection->table('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h', 'h.account_id', '=', 'a.id')
            ->select('a.id')
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->whereRaw('a.code LIKE ?', [$prefix])
            ->orderByRaw('a.code')
            ->limit(1)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $id = (array_values($q->first(null, []))[0] ?? false);
        if (! $id) {
            throw new \DomainException('أكمل الحسابات الافتراضية في دليل الحسابات قبل إصدار الفواتير.');
        }

        return (int) $id;
    }

    public function accountingInvoiceSettings(): array
    {
        $row = $this->connection->table('accounting_settings')
            ->where('id', 1)
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->first(null, false);

        return $row ?: [
            'seller_name' => '',
            'seller_vat_number' => '',
            'commercial_registration' => '',
            'seller_address' => '',
            'seller_address_en' => '',
            'seller_city' => '',
            'seller_city_en' => '',
            'country' => 'المملكة العربية السعودية',
            'standard_vat_rate' => '15.00',
            'invoice_prefix' => 'INV',
            'purchase_prefix' => 'PUR',
        ];
    }

    public function accountingInvoiceSettingsRender(): array
    {
        $panels = [];
        $s = $this->accountingInvoiceSettings();
        $panels[] = $this->views->make(
            'admin.invoicing.accounting-invoice-settings-render.box',
            ['siteContextService' => $this->siteContextService, 's' => $s ?? null]
        );

        return $panels;
    }

    public function accountingOpenInvoiceOptions(string $type): string
    {
        if (! in_array($type, ['sales', 'purchase'], true)) {
            return '';
        }
        $q = $this->connection->table('accounting_invoices as i')
            ->select('i.id', 'i.invoice_number',
                'i.counterparty_name')
            ->selectRaw(('i.grand_total + COALESCE((SELECT SUM(CASE WHEN '
                    .'a.adjustment_type=\'debit\' THEN a.total_amount ELSE '
                    .'-a.total_amount END) FROM accounting_invoice_adjustments a '
                    .'WHERE a.invoice_id=i.id),0) - COALESCE((SELECT SUM(CASE WHEN '
                    .'s.settlement_kind IN (\'refund\',\'supplier_refund\') THEN '
                    .'-s.amount ELSE s.amount END) FROM '
                    .'accounting_invoice_settlements s WHERE s.invoice_id=i.id),0) '
                    .'AS balance'))
            ->where('i.invoice_type', $type)
            ->orderByDesc('i.id')
            ->limit(500)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $viewData = [];
        foreach ($q as $row) {
            if ((float) $row['balance'] > 0.005) {
                $viewData['row-rows1'][] = [
                    'row' => $row ?? null,
                    'travelBookingService' => $this->travelBookingService,
                ];
            }
        }

        return $this->views->make(
            'admin.invoicing.accounting-open-invoice-options.html',
            ['sections' => $viewData ?? []],
        )->render();
    }

    public function accountingPostInvoiceJournal(
        ConnectionInterface $connection,
        int $invoiceId,
        string $number,
        string $type,
        string $date,
        string $party,
        array $lines,
        float $netTotal,
        float $vatTotal,
        float $grandTotal,
    ): int {
        $ar = $this->accountingInvoiceLeaf($connection, '1200', '12%');
        $vatOut = $this->accountingInvoiceLeaf($connection, '2100', '21%');
        $vatIn = $this->accountingInvoiceLeaf($connection, '1300', '13%');
        $ap = $this->accountingInvoiceLeaf($connection, '2200', '22%');
        $source = $type === 'sales' ? 'invoice_sale' : 'invoice_purchase';
        $description = ($type === 'sales' ? 'فاتورة مبيعات ' : 'فاتورة مشتريات ')
            .$number;
        $supplierName = '';
        if ($type === 'sales') {

            $q = $connection->table('accounting_invoices')
                ->select('supplier_name')
                ->where('id', $invoiceId)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $supplierName = (string) ((array_values($q->first(null, []))[0] ?? false) ?: '');
        }
        $entry = (int) $connection->table('accounting_entries')
            ->insertGetId([
                'entry_date' => $date,
                'description' => $description,
                'source_type' => $source,
                'source_id' => (string) $invoiceId,
                'supplier' => $supplierName ?: $party,
                'created_by' => $this->adminAccountingService->accountingActor(),
            ]);

        if ($type === 'sales') {
            $insert = $connection->table('accounting_lines')
                ->insert([
                    'entry_id' => $entry,
                    'account_id' => $ar,
                    'debit' => number_format($grandTotal, 2, '.', ''),
                    'credit' => '0.00',
                    'cost_center_id' => null,
                ]);

            foreach ($lines as $line) {
                $typeQ = $connection->table('accounting_accounts')
                    ->select('account_type')
                    ->where('id', $line['account_id'])
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $accountType = (string) (array_values($typeQ->first(null, []))[0] ?? false);
                if (! in_array($accountType, ['revenue', 'liability'], true)) {
                    throw new \DomainException('حساب بند فاتورة المبيعات غير صالح.');
                }
                $insert = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $line['account_id'],
                        'debit' => '0.00',
                        'credit' => $line['net_amount'],
                        'cost_center_id' => $line['cost_center_id'] ?? null,
                    ]);
            }
            if ($vatTotal > 0) {
                $insert = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $vatOut,
                        'debit' => '0.00',
                        'credit' => number_format($vatTotal, 2, '.', ''),
                        'cost_center_id' => null,
                    ]);
            }
        } else {
            foreach ($lines as $line) {
                $insert = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $line['account_id'],
                        'debit' => $line['net_amount'],
                        'credit' => '0.00',
                        'cost_center_id' => $line['cost_center_id'] ?? null,
                    ]);
            }
            if ($vatTotal > 0) {
                $insert = $connection->table('accounting_lines')
                    ->insert([
                        'entry_id' => $entry,
                        'account_id' => $vatIn,
                        'debit' => number_format($vatTotal, 2, '.', ''),
                        'credit' => '0.00',
                        'cost_center_id' => null,
                    ]);
            }
            $insert = $connection->table('accounting_lines')
                ->insert([
                    'entry_id' => $entry,
                    'account_id' => $ap,
                    'debit' => '0.00',
                    'credit' => number_format($grandTotal, 2, '.', ''),
                    'cost_center_id' => null,
                ]);
        }

        return $entry;
    }

    public function accountingRenderAdjustmentDocument(int $id): array
    {
        $panels = [];

        $q = $this->connection->table('accounting_invoice_adjustments as a')
            ->join('accounting_invoices as i', 'i.id', '=', 'a.invoice_id')
            ->selectRaw(('a.*,i.invoice_number,i.invoice_type,i.counterparty_name,'
                            .'i.seller_name,i.seller_vat_number'))
            ->where('a.id', $id)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $a = $q->first(null, false);
        if (! $a) {
            $panels[] = $this->views->make('admin.invoicing.accounting-render-adjustment-document.box');

            return $panels;
        }
        $title = $a['adjustment_type'] === 'credit' ? 'إشعار دائن' : 'إشعار مدين';
        $panels[] = $this->views->make(
            'admin.invoicing.accounting-render-adjustment-document.tax-invoice-toolbar',
            [
                'title' => $title ?? null,
                'a' => $a ?? null,
                'travelBookingService' => $this->travelBookingService,
            ]
        );

        return $panels;
    }

    public function accountingRenderInvoiceDocument(int $id): array
    {
        $panels = [];
        $connection = $this->connection;

        $q = $connection->table('accounting_invoices')
            ->where('id', $id)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $invoice = $q->first(null, false);
        if (! $invoice) {
            $panels[] = $this->views->make('admin.invoicing.accounting-render-invoice-document.box');

            return $panels;
        }

        $q = $connection->table('accounting_invoice_lines as l')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->selectRaw('l.*,a.code,a.name_ar')
            ->where('l.invoice_id', $id)
            ->orderByRaw('l.line_number')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $lines = $q->all();
        $sales = $invoice['invoice_type'] === 'sales';
        if (! empty($invoice['booking_id']) && trim((string) ($invoice['supplier_name'] ?? '')) === '') {
            $booking = $connection->table('bookings as b')
                ->join('offers as o', 'o.id', '=', 'b.offer_id')
                ->selectRaw('b.*,b.flight_details AS booking_flight_details,o.kind AS kind,'
                    .'o.title AS title,o.flight_details AS offer_flight_details')
                ->where('b.id', (int) $invoice['booking_id'])
                ->first();
            if ($booking) {
                $invoice['supplier_name'] = $this->bookingSupplierResolverService->resolve((array) $booking);
            }
        }
        $qrSlug = $this->customerTaxInvoiceService->ensureInvoiceSlug(
            (int) $invoice['id'],
            ! empty($invoice['booking_id']) ? (int) $invoice['booking_id'] : null,
        );
        $title = $sales ? $invoice['document_category'] === 'simplified' ? 'فاتورة ضريبية مبسطة' :
            'فاتورة ضريبية' : 'فاتورة مشتريات';
        $responseData = [];
        $responseData['tax-invoice-toolbar'] = [
            'title' => $title ?? null,
            'invoice' => $invoice ?? null,
            'sales' => $sales ?? null,
            'siteContextService' => $this->siteContextService,
            'invoiceQrUrl' => '/invoice-qr/'.$qrSlug,
        ];
        foreach ($lines as $i => $line) {
            $responseData['line-rows1'][] = [
                'i' => $i ?? null,
                'line' => $line ?? null,
                'travelBookingService' => $this->travelBookingService,
            ];
        }
        $responseData['tax-invoice-bottom'] = [
            'invoice' => $invoice ?? null,
            'siteContextService' => $this->siteContextService,
            'travelBookingService' => $this->travelBookingService,
        ];
        $responseData['attachments'] = [
            'attachments' => $this->accountingAttachmentService->forDocuments($connection, [
                'invoice_id' => $id,
                'entry_id' => (int) ($invoice['journal_entry_id'] ?? 0),
            ]),
            'isEnglish' => $this->siteContextService->currentLanguage() === 'en',
        ];
        $panels[] = $this->views->make(
            'admin.invoicing.accounting-render-invoice-document.panel-2',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }
}
