{{-- @preserve-markup --}}
<div class="tax-invoice-toolbar">
    <a class="btn secondary" href="/admin/accounting?view=invoices">رجوع للفواتير
    </a>
    <button type="button" class="btn" onclick="window.print()">طباعة / حفظ PDF
    </button>
</div>
<article class="tax-invoice-paper">
    <header class="tax-invoice-header">
        <div>
            <div class="tax-invoice-brand">وجهة 
                <small>WIJHA
                </small>
            </div>
            <h1>{!! $title !!}
            </h1>
            <span class="tax-invoice-state">{{ !empty($invoice['booking_id']) && $sales ? 'مدفوعة · نسخة داخلية للطباعة' : 'صادرة · نسخة داخلية للطباعة' }}
            </span>
        </div>
        <div class="tax-invoice-qr">
            <img src="{{ $invoiceQrUrl }}" alt="{{ $siteContextService->currentLanguage() === 'en' ? 'Invoice verification QR code' : 'رمز التحقق من الفاتورة' }}" width="136" height="136">
            <small class="tax-invoice-qr-caption">{{ $siteContextService->currentLanguage() === 'en' ? 'Scan to view invoice details' : 'امسح الرمز لعرض بيانات الفاتورة' }}</small>
        </div>
        <div class="tax-invoice-number">
            <small>رقم الفاتورة
            </small>
            <strong>{{ $invoice['invoice_number'] }}
            </strong>
            <small>تاريخ الإصدار · {{ $invoice['issue_date'] }}
            </small>
        </div>
    </header>
    <div class="tax-invoice-parties">
        <section>
            <h2>{!! $sales ? 'البائع' : 'المنشأة المشترية' !!}
            </h2>
            <strong>{{ $invoice['seller_name'] }}
            </strong>
            <p>الرقم الضريبي: {{ $invoice['seller_vat_number'] }}
            </p>{!! $invoice['seller_cr_number'] ? '
            <p>السجل التجاري: ' . $siteContextService->h($invoice['seller_cr_number']) . '
            </p>' : '' !!}{!! $invoice['seller_address'] ? '
            <p>' . $siteContextService->h($invoice['seller_address']) . '
            </p>' : '' !!}{!! $invoice['seller_city'] ? '
            <p>' . $siteContextService->h($invoice['seller_city']) . '
            </p>' : '' !!}
        </section>
        <section>
            <h2>{!! $sales ? 'العميل' : 'المورد' !!}
            </h2>
            <strong>{{ $invoice['counterparty_name'] }}
            </strong>{!! $invoice['counterparty_vat_number'] ? '
            <p>الرقم الضريبي: ' . $siteContextService->h($invoice['counterparty_vat_number']) . '
            </p>' : '' !!}{!! $invoice['counterparty_address'] ? '
            <p>' . $siteContextService->h($invoice['counterparty_address']) . '
            </p>' : '' !!}{!! $invoice['counterparty_reference'] ? '
            <p>مرجع الطرف: ' . $siteContextService->h($invoice['counterparty_reference']) . '
            </p>' : '' !!}
            @if($sales && trim((string) ($invoice['supplier_name'] ?? '')) !== '')
                <p>{{ $siteContextService->currentLanguage() === 'en'
                    ? ($invoice['service_kind'] === 'hotel' ? 'Hotel provider: ' : 'Airline: ')
                    : ($invoice['service_kind'] === 'hotel' ? 'مزود الفندق: ' : 'شركة الطيران: ') }}
                    <strong>{{ $invoice['supplier_name'] }}</strong>
                </p>
            @endif()
        </section>
    </div>
    <div class="accounting-table tax-invoice-lines">
        <table>
            <thead>
                <tr>
                    <th>#
                    </th>
                    <th>البيان
                    </th>
                    <th>الكمية
                    </th>
                    <th>سعر الوحدة
                    </th>
                    <th>قبل الضريبة
                    </th>
                    <th>النسبة
                    </th>
                    <th>VAT
                    </th>
                    <th>شامل الضريبة
                    </th>
                </tr>
            </thead>
            <tbody>
