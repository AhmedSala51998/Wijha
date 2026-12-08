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
            <span class="tax-invoice-state">مستند داخلي مرتبط بفاتورة ضريبية
            </span>
        </div>
        <div class="tax-invoice-number">
            <small>رقم الإشعار
            </small>
            <strong>{{ $a['adjustment_number'] }}
            </strong>
            <small>التاريخ · {{ $a['adjustment_date'] }}
            </small>
        </div>
    </header>
    <div class="tax-invoice-parties">
        <section>
            <h2>المنشأة
            </h2>
            <strong>{{ $a['seller_name'] }}
            </strong>
            <p>الرقم الضريبي: {{ $a['seller_vat_number'] }}
            </p>
        </section>
        <section>
            <h2>{!! $a['invoice_type'] === 'sales' ? 'العميل' : 'المورد' !!}
            </h2>
            <strong>{{ $a['counterparty_name'] }}
            </strong>
            <p>الفاتورة الأصلية: {{ $a['invoice_number'] }}
            </p>
        </section>
    </div>
    <div class="tax-invoice-bottom">
        <div class="tax-invoice-notes">
            <p>السبب: {{ $a['reason'] }}
            </p>
            <small>غير مرسل إلى منصة هيئة الزكاة والضريبة والجمارك.
            </small>
        </div>
        <div class="tax-invoice-totals">
            <div>
                <span>الصافي
                </span>
                <strong>{!! $travelBookingService->money($a['net_amount']) !!}
                </strong>
            </div>
            <div>
                <span>ضريبة القيمة المضافة
                </span>
                <strong>{!! $travelBookingService->money($a['vat_amount']) !!}
                </strong>
            </div>
            <div class="tax-invoice-grand">
                <span>الإجمالي
                </span>
                <strong>{!! $travelBookingService->money($a['total_amount']) !!}
                </strong>
            </div>
        </div>
    </div>
</article>
