{{-- @preserve-markup --}}
@php($en = ($language ?? 'ar') === 'en')
<style>
.customer-tax-flight-legs{display:grid;gap:10px;margin-top:14px}.customer-tax-flight-leg{padding:12px;border:1px solid #d4e2e8;border-radius:10px;background:#fff;break-inside:avoid}.customer-tax-flight-leg h3{margin:0 0 9px;font-size:14px}.customer-tax-flight-route{display:grid;grid-template-columns:1fr 1fr;gap:10px}.customer-tax-flight-point{display:grid;gap:4px}.customer-tax-flight-point small{color:#4a6674}.customer-tax-flight-point strong{overflow-wrap:anywhere}.customer-tax-flight-terminal{color:#294d5c;font-size:12px}@media(max-width:600px){.customer-tax-flight-route{grid-template-columns:1fr}}
</style>
<article class="customer-tax-invoice">
    <header class="customer-tax-invoice-head">
        <div class="customer-tax-invoice-company">
            <span class="customer-tax-invoice-brand">{{ $en ? 'WIJHA · وجهة' : 'وجهة · WIJHA' }}</span>
            <h1>{{ $en ? 'Tax invoice' : 'فاتورة ضريبية' }}</h1>
            <strong>{{ $invoice['seller_name'] }}</strong>
            @if($invoice['seller_cr_number'] !== '')<small>{{ $en ? 'Commercial registration' : 'السجل التجاري' }}: <b dir="ltr">{{ $invoice['seller_cr_number'] }}</b></small>@endif()
            @if($invoice['seller_vat_number'] !== '')<small>{{ $en ? 'VAT number' : 'الرقم الضريبي' }}: <b dir="ltr">{{ $invoice['seller_vat_number'] }}</b></small>@endif()
            @if($invoice['seller_address'] !== '')<small>{{ $invoice['seller_address'] }}{{ $invoice['seller_city'] !== '' ? ' · '.$invoice['seller_city'] : '' }}</small>@endif()
        </div>
        <div class="customer-tax-invoice-qrbox">
            <img src="{{ $qrUrl }}" alt="{{ $en ? 'Invoice verification QR code' : 'رمز التحقق من الفاتورة' }}">
            <small class="customer-tax-invoice-qr-caption">{{ $en ? 'Scan to view invoice details' : 'امسح الرمز لعرض بيانات الفاتورة' }}</small>
        </div>
        <div class="customer-tax-invoice-identifiers">
            <span class="customer-tax-invoice-status">{{ $invoice['is_paid'] ? ($en ? 'Paid in full' : 'مدفوعة بالكامل') : (($invoice['paid_total'] ?? 0) > 0 ? ($en ? 'Partially paid' : 'مدفوعة جزئيًا') : ($en ? 'Due' : 'مستحقة')) }}</span>
            <small>{{ $en ? 'Invoice number' : 'رقم الفاتورة' }}</small>
            <strong dir="ltr">{{ $invoice['invoice_number'] }}</strong>
            <small>{{ $en ? 'Issue date' : 'تاريخ الإصدار' }}</small>
            <b dir="ltr">{{ $invoice['issue_date'] }}</b>
        </div>
    </header>

    <div class="customer-tax-parties">
        <section>
            <h2>{{ $en ? 'Seller' : 'الشركة' }}</h2>
            <strong>{{ $invoice['seller_name'] }}</strong>
            @if($invoice['seller_cr_number'] !== '')<p>{{ $en ? 'Commercial registration' : 'السجل التجاري' }}: <b dir="ltr">{{ $invoice['seller_cr_number'] }}</b></p>@endif()
            @if($invoice['seller_vat_number'] !== '')<p>{{ $en ? 'VAT number' : 'الرقم الضريبي' }}: <b dir="ltr">{{ $invoice['seller_vat_number'] }}</b></p>@endif()
            @if($invoice['seller_address'] !== '')<p>{{ $invoice['seller_address'] }}{{ $invoice['seller_city'] !== '' ? ' · '.$invoice['seller_city'] : '' }}</p>@endif()
        </section>
        <section>
            <h2>{{ $en ? 'Customer' : 'العميل' }}</h2>
            <strong>{{ $invoice['customer_name'] }}</strong>
            @if($invoice['reference_code'] !== '')<p>{{ $en ? 'Booking reference' : 'مرجع الحجز' }}: <b dir="ltr">{{ $invoice['reference_code'] }}</b></p>@endif()
        </section>
    </div>

    <section class="customer-tax-booking">
        <h2>{{ $en ? 'Booking details' : 'تفاصيل الحجز' }}</h2>
        <div class="customer-tax-booking-facts">
            <div><small>{{ $en ? 'Service' : 'الخدمة' }}</small><strong>{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel stay' : 'Flight') : ($invoice['service_kind'] === 'hotel' ? 'إقامة فندقية' : 'رحلة طيران') }} · {{ $en ? $invoice['service_title_en'] : $invoice['service_title'] }}</strong></div>
            @if(trim((string) ($invoice['supplier_name'] ?? '')) !== '')<div><small>{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel provider' : 'Airline') : ($invoice['service_kind'] === 'hotel' ? 'مزود الفندق' : 'شركة الطيران') }}</small><strong>{{ $invoice['supplier_name'] }}</strong></div>@endif()
            @if($invoice['route_or_location'] !== '')<div><small>{{ $en ? 'Destination / route' : 'الوجهة / المسار' }}</small><strong>{{ $en ? $invoice['route_or_location_en'] : $invoice['route_or_location'] }}</strong></div>@endif()
            @if($invoice['service_kind'] === 'hotel')
                <div><small>{{ $en ? 'Check-in' : 'تاريخ الوصول' }}</small><strong dir="ltr">{{ $invoice['travel_date'] }}</strong></div>
                <div><small>{{ $en ? 'Check-out' : 'تاريخ المغادرة' }}</small><strong dir="ltr">{{ $invoice['end_date'] !== '' ? $invoice['end_date'] : '—' }}</strong></div>
                <div><small>{{ $en ? 'Guests' : 'الضيوف' }}</small><strong>{{ $invoice['guests'] }}</strong></div>
            @else
                <div><small>{{ $en ? 'Travel date' : 'تاريخ السفر' }}</small><strong dir="ltr">{{ $invoice['travel_date'] }}{{ $invoice['end_date'] !== '' ? ' – '.$invoice['end_date'] : '' }}</strong></div>
                <div><small>{{ $en ? 'Travelers' : 'المسافرون' }}</small><strong>{{ $invoice['guests'] }}</strong></div>
            @endif
        </div>
        @if(!empty($invoice['flight_legs']))
            <div class="customer-tax-flight-legs">
                @foreach($invoice['flight_legs'] as $leg)
                    <article class="customer-tax-flight-leg">
                        <h3>{{ $en ? 'Flight' : 'الرحلة' }} {{ $leg['flight_number'] }}</h3>
                        <div class="customer-tax-flight-route">
                            <div class="customer-tax-flight-point">
                                <small>{{ $en ? 'Departure' : 'المغادرة' }}</small>
                                <strong dir="ltr">{{ $leg['departure_date'] }} · {{ $leg['departure_time'] }}</strong>
                                <span>{{ $leg['from_airport'] }} ({{ $leg['from_code'] }})</span>
                                <span class="customer-tax-flight-terminal">{{ $en ? 'Departure terminal' : 'صالة المغادرة' }}:
                                    {{ $leg['from_terminal_name'] !== '' ? $leg['from_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}
                                    @if($leg['from_terminal_number'] !== '') · {{ $en ? 'No.' : 'رقم' }} {{ $leg['from_terminal_number'] }}@endif
                                </span>
                            </div>
                            <div class="customer-tax-flight-point">
                                <small>{{ $en ? 'Arrival' : 'الوصول' }}</small>
                                <strong dir="ltr">{{ $leg['arrival_date'] }} · {{ $leg['arrival_time'] }}</strong>
                                <span>{{ $leg['to_airport'] }} ({{ $leg['to_code'] }})</span>
                                <span class="customer-tax-flight-terminal">{{ $en ? 'Arrival terminal' : 'صالة الوصول' }}:
                                    {{ $leg['to_terminal_name'] !== '' ? $leg['to_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}
                                    @if($leg['to_terminal_number'] !== '') · {{ $en ? 'No.' : 'رقم' }} {{ $leg['to_terminal_number'] }}@endif
                                </span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <div class="customer-tax-lines">
        <table>
            <thead><tr>
                <th>#</th><th>{{ $en ? 'Description' : 'البيان' }}</th><th>{{ $en ? 'Qty' : 'الكمية' }}</th>
                <th>{{ $en ? 'Unit price incl. VAT' : 'سعر الفرد شامل الضريبة' }}</th>
                <th>{{ $en ? 'Before VAT' : 'قبل الضريبة' }}</th><th>{{ $en ? 'VAT' : 'الضريبة' }}</th>
                <th>{{ $en ? 'Total incl. VAT' : 'الإجمالي شامل الضريبة' }}</th>
            </tr></thead>
            <tbody><tr>
                <td>1</td>
                <td>{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel booking' : 'Flight booking') : ($invoice['service_kind'] === 'hotel' ? 'حجز إقامة' : 'حجز رحلة') }}{{ $invoice['reference_code'] !== '' ? ' · '.$invoice['reference_code'] : '' }}</td>
                <td>{{ max(1, (int) $invoice['guests']) }}</td>
                <td>{{ number_format($invoice['unit_gross'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</td>
                <td>{{ number_format($invoice['net_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</td>
                <td>{{ number_format($invoice['vat_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</td>
                <td>{{ number_format($invoice['grand_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</td>
            </tr></tbody>
        </table>
    </div>

    <div class="customer-tax-bottom">
        <p class="customer-tax-note">{{ $en ? 'Customer copy: booking summary and invoice balance.' : 'نسخة العميل: ملخص الحجز ورصيد الفاتورة.' }}</p>
        <div class="customer-tax-totals">
            <div><span>{{ $en ? 'Subtotal before VAT' : 'الإجمالي قبل الضريبة' }}</span><strong>{{ number_format($invoice['net_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</strong></div>
            <div><span>{{ $en ? 'VAT' : 'ضريبة القيمة المضافة' }} ({{ number_format($invoice['vat_rate'], 2) }}%)</span><strong>{{ number_format($invoice['vat_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</strong></div>
            <div class="customer-tax-grand"><span>{{ $en ? 'Invoice total' : 'إجمالي الفاتورة' }}</span><strong>{{ number_format($invoice['grand_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</strong></div>
            <div><span>{{ $en ? 'Paid' : 'المدفوع' }}</span><strong>{{ number_format($invoice['paid_total'] ?? 0, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</strong></div>
            <div><span>{{ $en ? 'Remaining due' : 'المتبقي المستحق' }}</span><strong>{{ number_format($invoice['remaining_total'] ?? 0, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</strong></div>
        </div>
    </div>
</article>
