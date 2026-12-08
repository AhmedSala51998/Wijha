@php($en = ($language ?? 'ar') === 'en')
<!doctype html>
<html lang="{{ $en ? 'en' : 'ar' }}" dir="{{ $en ? 'ltr' : 'rtl' }}">
<body style="margin:0;background:#f1f6f8;color:#173b4c;font-family:Arial,Tahoma,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f6f8;padding:24px 8px"><tr><td align="center">
    <table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;width:100%;background:#fff;border:1px solid #d8e5ea;border-radius:16px;overflow:hidden">
        <tr><td style="padding:24px;background:#0b2e42;color:#fff">
            <img src="cid:wijha-logo" width="120" alt="Wijha">
            <h1 style="margin:18px 0 8px;color:#fff;font-size:24px">{{ $en ? 'Payment confirmed' : 'تم تأكيد الدفع' }}</h1>
            <p style="margin:0;color:#e0edf1">{{ $en ? 'Hello' : 'مرحبًا' }} {{ $invoice['customer_name'] }}، {{ $invoice['is_paid'] ? ($en ? 'your booking is confirmed and paid in full.' : 'تم تأكيد حجزك وسداده بالكامل.') : ($en ? 'your booking is confirmed. The invoice balance is shown below.' : 'تم تأكيد حجزك، وتجد رصيد الفاتورة الموضح أدناه.') }}</p>
        </td></tr>
        <tr><td style="padding:22px">
            <h2 style="margin:0 0 12px;font-size:19px">{{ $en ? 'Booking summary' : 'ملخص الحجز' }}</h2>
            <p style="margin:6px 0">{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel stay' : 'Flight') : ($invoice['service_kind'] === 'hotel' ? 'إقامة فندقية' : 'رحلة طيران') }} · {{ $en ? $invoice['service_title_en'] : $invoice['service_title'] }}</p>
            @if(trim((string) ($invoice['supplier_name'] ?? '')) !== '')<p style="margin:6px 0">{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel provider' : 'Airline') : ($invoice['service_kind'] === 'hotel' ? 'مزود الفندق' : 'شركة الطيران') }}: <b>{{ $invoice['supplier_name'] }}</b></p>@endif()
            @if($invoice['route_or_location'] !== '')<p style="margin:6px 0">{{ $en ? $invoice['route_or_location_en'] : $invoice['route_or_location'] }}</p>@endif()
            <p style="margin:6px 0">{{ $en ? 'Travel date' : 'تاريخ السفر' }}: <b dir="ltr">{{ $invoice['travel_date'] }}{{ $invoice['end_date'] !== '' ? ' – '.$invoice['end_date'] : '' }}</b></p>
            @foreach($invoice['flight_legs'] ?? [] as $leg)
                <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="margin:10px 0;border:1px solid #d8e5ea;border-radius:8px;border-collapse:separate">
                    <tr><td colspan="2" style="background:#edf5f7"><b>{{ $en ? 'Flight' : 'الرحلة' }} {{ $leg['flight_number'] }}</b></td></tr>
                    <tr>
                        <td valign="top" style="border-top:1px solid #d8e5ea">
                            <b>{{ $en ? 'Departure' : 'المغادرة' }}</b><br>
                            <span dir="ltr">{{ $leg['departure_date'] }} · {{ $leg['departure_time'] }}</span><br>
                            {{ $leg['from_airport'] }} ({{ $leg['from_code'] }})
                            <br><small>{{ $en ? 'Departure terminal' : 'صالة المغادرة' }}: {{ $leg['from_terminal_name'] !== '' ? $leg['from_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}{{ $leg['from_terminal_number'] !== '' ? ' · '.$leg['from_terminal_number'] : '' }}</small>
                        </td>
                        <td valign="top" style="border-top:1px solid #d8e5ea">
                            <b>{{ $en ? 'Arrival' : 'الوصول' }}</b><br>
                            <span dir="ltr">{{ $leg['arrival_date'] }} · {{ $leg['arrival_time'] }}</span><br>
                            {{ $leg['to_airport'] }} ({{ $leg['to_code'] }})
                            <br><small>{{ $en ? 'Arrival terminal' : 'صالة الوصول' }}: {{ $leg['to_terminal_name'] !== '' ? $leg['to_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}{{ $leg['to_terminal_number'] !== '' ? ' · '.$leg['to_terminal_number'] : '' }}</small>
                        </td>
                    </tr>
                </table>
            @endforeach
            <p style="margin:6px 0">{{ $en ? 'Travelers / guests' : 'المسافرون / الضيوف' }}: <b>{{ $invoice['guests'] }}</b></p>
            <p style="margin:6px 0">{{ $en ? 'Booking reference' : 'مرجع الحجز' }}: <b dir="ltr">{{ $invoice['reference_code'] }}</b></p>
            <hr style="border:0;border-top:1px solid #d8e5ea;margin:22px 0">
            <h2 style="margin:0 0 12px;font-size:19px">{{ $en ? 'Simplified tax invoice' : 'الفاتورة الضريبية المبسطة' }}</h2>
            @if($invoice['guests'] > 1)<p style="margin:6px 0">{{ $en ? 'Price per traveler (including VAT)' : 'سعر الفرد شامل الضريبة' }}: <b>{{ number_format($invoice['unit_gross'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></p>@endif()
            <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse">
                <tr><td style="border-bottom:1px solid #d8e5ea">{{ $en ? 'Amount before VAT' : 'القيمة قبل الضريبة' }}</td><td align="left" style="border-bottom:1px solid #d8e5ea"><b>{{ number_format($invoice['net_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                <tr><td style="border-bottom:1px solid #d8e5ea">{{ $en ? 'VAT' : 'ضريبة القيمة المضافة' }} ({{ number_format($invoice['vat_rate'], 2) }}%)</td><td align="left" style="border-bottom:1px solid #d8e5ea"><b>{{ number_format($invoice['vat_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                <tr style="background:#e9f3f5"><td><b>{{ $en ? 'Invoice total' : 'إجمالي الفاتورة' }}</b></td><td align="left"><b>{{ number_format($invoice['grand_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                <tr><td>{{ $en ? 'Paid' : 'المدفوع' }}</td><td align="left"><b>{{ number_format($invoice['paid_total'] ?? 0, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                <tr><td>{{ $en ? 'Remaining due' : 'المتبقي المستحق' }}</td><td align="left"><b>{{ number_format($invoice['remaining_total'] ?? 0, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
            </table>
            <p style="margin:18px 0 8px">{{ $en ? 'Invoice number' : 'رقم الفاتورة' }}: <b dir="ltr">{{ $invoice['invoice_number'] }}</b></p>
            <p style="margin:6px 0">{{ $en ? 'Issue date' : 'تاريخ الإصدار' }}: <b dir="ltr">{{ $invoice['issue_date'] }}</b> · {{ $en ? $invoice['status_en'] : $invoice['status'] }}</p>
            <p style="margin:16px 0 8px">{{ $en ? 'Scan the QR code to verify the invoice:' : 'امسح الرمز للتحقق من الفاتورة:' }}</p>
            <p style="text-align:center;margin:10px"><a href="{{ $invoiceUrl }}"><img src="{{ $qrUrl }}" width="144" height="144" alt="{{ $en ? 'Invoice verification QR code' : 'رمز التحقق من الفاتورة' }}" style="display:inline-block;border:2px solid #d4e2e8;border-radius:10px;background:#fff"></a></p>
            <p style="text-align:center"><a href="{{ $invoiceUrl }}" style="display:inline-block;padding:12px 18px;background:#ffbd55;color:#123b4c;text-decoration:none;border-radius:8px;font-weight:bold">{{ $en ? 'Open / download invoice' : 'عرض / تحميل الفاتورة' }}</a></p>
            <p style="text-align:center"><a href="{{ $bookingUrl }}" style="display:inline-block;padding:12px 18px;background:#edf5f7;color:#123b4c;text-decoration:none;border-radius:8px;font-weight:bold">{{ $en ? 'View full booking details' : 'عرض تفاصيل الحجز كاملة' }}</a></p>
            <p style="margin:18px 0 0;padding:14px;border-radius:10px;background:#edf5f7;color:#294d5c;font-size:13px">{{ !empty($attachmentsIncluded) ? ($en ? 'Two PDF files are attached: your booking document and your tax invoice. Download either attachment to keep a copy.' : 'أرفقنا ملفين بصيغة PDF: مستند الحجز والفاتورة الضريبية. حمّل المرفقين للاحتفاظ بنسخة.') : ($en ? 'Your documents are available from the buttons above. PDF attachments could not be prepared for this message.' : 'مستنداتك متاحة من الزرين أعلاه. تعذّر تجهيز مرفقات PDF لهذه الرسالة.') }}</p>
            <p style="margin:20px 0 0;color:#607b87;font-size:12px;line-height:1.7">{{ $en ? 'This is a demonstration booking and tax document. It is not a ticket issued by an airline, a hotel confirmation, or an invoice submitted to ZATCA.' : 'هذا مستند حجز وفاتورة ضمن النسخة التجريبية؛ وليس تذكرة صادرة من شركة الطيران أو تأكيدًا من الفندق أو فاتورة مرسلة إلى منصة الهيئة.' }}</p>
        </td></tr>
    </table>
</td></tr></table>
</body></html>
