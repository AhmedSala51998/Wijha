@php($en = ($language ?? 'ar') === 'en')
@php($dir = $en ? 'ltr' : 'rtl')
@php($align = $en ? 'left' : 'right')
<!doctype html>
<html lang="{{ $en ? 'en' : 'ar' }}" dir="{{ $dir }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body dir="{{ $dir }}" style="margin:0;padding:0;background:#eef4f6;color:#173b4c;font-family:Arial,Tahoma,sans-serif">
<table role="presentation" dir="{{ $dir }}" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#eef4f6">
    <tr><td align="center" style="padding:28px 12px">
        <table role="presentation" dir="{{ $dir }}" width="640" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:640px;background:#fff;border:1px solid #d7e4e9;border-radius:18px;overflow:hidden">
            <tr><td height="6" style="height:6px;background:#ffbd55;font-size:0;line-height:0">&nbsp;</td></tr>
            <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:24px 28px 22px;background:#0b3045;color:#fff;text-align:{{ $align }}">
                <img src="cid:wijha-logo" width="82" height="82" alt="Wijha" style="display:block;width:82px;height:82px;border:0;border-radius:14px;margin:0 0 18px">
                <p style="margin:0 0 7px;color:#64d5de;font-size:13px;font-weight:bold;letter-spacing:.4px">{{ $en ? 'WIJHA · YOUR TRAVEL COMPANION' : 'وجهة · رفيق رحلتك' }}</p>
                <h1 style="margin:0 0 10px;color:#fff;font-size:25px;line-height:1.35">{{ $invoice['is_paid'] ? ($en ? 'Payment confirmed' : 'تم تأكيد الدفع') : ($en ? 'Booking confirmed' : 'تم تأكيد الحجز') }}</h1>
                <p dir="{{ $dir }}" style="margin:0;color:#e0edf1;font-size:15px;line-height:1.8;text-align:{{ $align }}">
                    {{ $en ? 'Hello' : 'مرحبًا' }} {{ $invoice['customer_name'] }}،
                    {{ $invoice['is_paid'] ? ($en ? 'your booking is confirmed and paid in full.' : 'تم تأكيد حجزك وسداده بالكامل.') : ($en ? 'your booking is confirmed. The invoice balance is shown below.' : 'تم تأكيد حجزك، وتجد رصيد الفاتورة الموضح أدناه.') }}
                </p>
            </td></tr>
            <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:26px 28px;text-align:{{ $align }}">
                <h2 style="margin:0 0 13px;color:#123b4c;font-size:19px">{{ $en ? 'Booking summary' : 'ملخص الحجز' }}</h2>
                <table role="presentation" dir="{{ $dir }}" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #d8e5ea;border-radius:12px;background:#f6f9fa">
                    <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:15px 16px;text-align:{{ $align }};line-height:1.8">
                        <strong>{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel stay' : 'Flight') : ($invoice['service_kind'] === 'hotel' ? 'إقامة فندقية' : 'رحلة طيران') }}</strong>
                        · {{ $en ? $invoice['service_title_en'] : $invoice['service_title'] }}
                        @if(trim((string) ($invoice['supplier_name'] ?? '')) !== '')<br><span style="color:#55717e">{{ $en ? ($invoice['service_kind'] === 'hotel' ? 'Hotel provider' : 'Airline') : ($invoice['service_kind'] === 'hotel' ? 'مزود الفندق' : 'شركة الطيران') }}:</span> <b>{{ $invoice['supplier_name'] }}</b>@endif()
                        @if($invoice['route_or_location'] !== '')<br><span>{{ $en ? $invoice['route_or_location_en'] : $invoice['route_or_location'] }}</span>@endif()
                        @if($invoice['service_kind'] === 'hotel')
                            <br><span style="color:#55717e">{{ $en ? 'Check-in' : 'تاريخ الوصول' }}:</span> <b dir="ltr">{{ $invoice['travel_date'] }}</b>
                            <br><span style="color:#55717e">{{ $en ? 'Check-out' : 'تاريخ المغادرة' }}:</span> <b dir="ltr">{{ $invoice['end_date'] !== '' ? $invoice['end_date'] : '—' }}</b>
                            <br><span style="color:#55717e">{{ $en ? 'Guests' : 'الضيوف' }}:</span> <b>{{ $invoice['guests'] }}</b>
                        @else
                            <br><span style="color:#55717e">{{ $en ? 'Travel date' : 'تاريخ السفر' }}:</span> <b dir="ltr">{{ $invoice['travel_date'] }}{{ $invoice['end_date'] !== '' ? ' – '.$invoice['end_date'] : '' }}</b>
                            <br><span style="color:#55717e">{{ $en ? 'Travelers' : 'المسافرون' }}:</span> <b>{{ $invoice['guests'] }}</b>
                        @endif
                        <br><span style="color:#55717e">{{ $en ? 'Booking reference' : 'مرجع الحجز' }}:</span> <b dir="ltr">{{ $invoice['reference_code'] }}</b>
                    </td></tr>
                </table>
                @foreach($invoice['flight_legs'] ?? [] as $leg)
                    <table role="presentation" dir="{{ $dir }}" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:10px;border:1px solid #d8e5ea;border-radius:10px">
                        <tr><td colspan="2" dir="{{ $dir }}" align="{{ $align }}" style="padding:10px 12px;background:#eaf3f5;text-align:{{ $align }}"><b>{{ $en ? 'Flight' : 'الرحلة' }} {{ $leg['flight_number'] }}</b></td></tr>
                        <tr>
                            <td width="50%" valign="top" dir="{{ $dir }}" align="{{ $align }}" style="padding:12px;text-align:{{ $align }};line-height:1.7;border-top:1px solid #d8e5ea">
                                <b>{{ $en ? 'Departure' : 'المغادرة' }}</b><br><span dir="ltr">{{ $leg['departure_date'] }} · {{ $leg['departure_time'] }}</span><br>{{ $leg['from_airport'] }} ({{ $leg['from_code'] }})<br><small style="color:#55717e">{{ $en ? 'Terminal' : 'الصالة' }}: {{ $leg['from_terminal_name'] !== '' ? $leg['from_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}{{ $leg['from_terminal_number'] !== '' ? ' · '.$leg['from_terminal_number'] : '' }}</small>
                            </td>
                            <td width="50%" valign="top" dir="{{ $dir }}" align="{{ $align }}" style="padding:12px;text-align:{{ $align }};line-height:1.7;border-top:1px solid #d8e5ea">
                                <b>{{ $en ? 'Arrival' : 'الوصول' }}</b><br><span dir="ltr">{{ $leg['arrival_date'] }} · {{ $leg['arrival_time'] }}</span><br>{{ $leg['to_airport'] }} ({{ $leg['to_code'] }})<br><small style="color:#55717e">{{ $en ? 'Terminal' : 'الصالة' }}: {{ $leg['to_terminal_name'] !== '' ? $leg['to_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}{{ $leg['to_terminal_number'] !== '' ? ' · '.$leg['to_terminal_number'] : '' }}</small>
                            </td>
                        </tr>
                    </table>
                @endforeach

                <h2 style="margin:24px 0 12px;color:#123b4c;font-size:19px">{{ $en ? 'Tax invoice' : 'الفاتورة الضريبية' }}</h2>
                <table role="presentation" dir="{{ $dir }}" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #d8e5ea;border-radius:12px;overflow:hidden">
                    @if($invoice['guests'] > 1)<tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:10px 13px;border-bottom:1px solid #e3ecef;text-align:{{ $align }}">{{ $en ? 'Price per traveler (incl. VAT)' : 'سعر الفرد شامل الضريبة' }}</td><td dir="ltr" align="left" style="padding:10px 13px;border-bottom:1px solid #e3ecef;white-space:nowrap"><b>{{ number_format($invoice['unit_gross'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>@endif()
                    <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:10px 13px;border-bottom:1px solid #e3ecef;text-align:{{ $align }}">{{ $en ? 'Amount before VAT' : 'القيمة قبل الضريبة' }}</td><td dir="ltr" align="left" style="padding:10px 13px;border-bottom:1px solid #e3ecef;white-space:nowrap"><b>{{ number_format($invoice['net_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                    <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:10px 13px;border-bottom:1px solid #e3ecef;text-align:{{ $align }}">{{ $en ? 'VAT' : 'ضريبة القيمة المضافة' }} ({{ number_format($invoice['vat_rate'], 2) }}%)</td><td dir="ltr" align="left" style="padding:10px 13px;border-bottom:1px solid #e3ecef;white-space:nowrap"><b>{{ number_format($invoice['vat_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                    <tr style="background:#eaf3f5"><td dir="{{ $dir }}" align="{{ $align }}" style="padding:11px 13px;text-align:{{ $align }}"><b>{{ $en ? 'Invoice total' : 'إجمالي الفاتورة' }}</b></td><td dir="ltr" align="left" style="padding:11px 13px;white-space:nowrap"><b>{{ number_format($invoice['grand_total'], 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                    <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:10px 13px;text-align:{{ $align }}">{{ $en ? 'Paid' : 'المدفوع' }}</td><td dir="ltr" align="left" style="padding:10px 13px;white-space:nowrap"><b>{{ number_format($invoice['paid_total'] ?? 0, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                    <tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:10px 13px;text-align:{{ $align }}">{{ $en ? 'Remaining due' : 'المتبقي المستحق' }}</td><td dir="ltr" align="left" style="padding:10px 13px;white-space:nowrap"><b>{{ number_format($invoice['remaining_total'] ?? 0, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</b></td></tr>
                </table>
                <p dir="{{ $dir }}" style="margin:14px 0 20px;color:#55717e;font-size:13px;line-height:1.8;text-align:{{ $align }}">
                    {{ $en ? 'Invoice number' : 'رقم الفاتورة' }}: <b dir="ltr">{{ $invoice['invoice_number'] }}</b><br>
                    {{ $en ? 'Issue date' : 'تاريخ الإصدار' }}: <b dir="ltr">{{ $invoice['issue_date'] }}</b> · {{ $en ? $invoice['status_en'] : $invoice['status'] }}
                </p>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:20px 0 10px"><tr><td align="center">
                    <p style="margin:0 0 10px;color:#55717e;font-size:13px">{{ $en ? 'Scan to verify the invoice' : 'امسح الرمز للتحقق من الفاتورة' }}</p>
                    <a href="{{ $invoiceUrl }}" style="display:inline-block;padding:8px;border:1px solid #d4e2e8;border-radius:12px;background:#fff"><img src="cid:wijha-invoice-qr" width="150" height="150" alt="{{ $en ? 'Invoice verification QR code' : 'رمز التحقق من الفاتورة' }}" style="display:block;width:150px;height:150px;border:0"></a>
                </td></tr></table>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:20px"><tr><td align="center" style="padding:5px">
                    <a href="{{ $invoiceUrl }}" style="display:inline-block;padding:13px 20px;background:#ffbd55;color:#123b4c;text-decoration:none;border-radius:9px;font-weight:bold">{{ $en ? 'Open / download tax invoice' : 'عرض / تحميل الفاتورة الضريبية' }}</a>
                </td></tr><tr><td align="center" style="padding:5px">
                    <a href="{{ $bookingUrl }}" style="display:inline-block;padding:12px 18px;background:#eaf3f5;color:#123b4c;text-decoration:none;border-radius:9px;font-weight:bold">{{ $en ? 'View booking details' : 'عرض تفاصيل الحجز' }}</a>
                </td></tr></table>

                <table role="presentation" dir="{{ $dir }}" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:20px;background:#edf5f7;border-radius:10px"><tr><td dir="{{ $dir }}" align="{{ $align }}" style="padding:13px 15px;color:#294d5c;font-size:13px;line-height:1.8;text-align:{{ $align }}">
                    {{ !empty($attachmentsIncluded) ? ($en ? 'Two PDF files are attached: your booking document and tax invoice. Download them to keep your copies.' : 'أرفقنا ملفين بصيغة PDF: مستند الحجز والفاتورة الضريبية. يمكنك تحميلهما للاحتفاظ بنسختك.') : ($en ? 'Your documents are available from the buttons above. PDF attachments could not be prepared for this message.' : 'مستنداتك متاحة من الزرين أعلاه. تعذّر تجهيز مرفقات PDF لهذه الرسالة.') }}
                </td></tr></table>
                <p dir="{{ $dir }}" style="margin:18px 0 0;color:#6b828c;font-size:11px;line-height:1.8;text-align:{{ $align }}">{{ $en ? 'This is a demonstration booking and tax document. It is not a ticket issued by an airline, a hotel confirmation, or an invoice submitted to ZATCA.' : 'هذا مستند حجز وفاتورة ضمن النسخة التجريبية؛ وليس تذكرة صادرة من شركة الطيران أو تأكيدًا من الفندق أو فاتورة مرسلة إلى منصة الهيئة.' }}</p>
            </td></tr>
            <tr><td align="center" style="padding:14px;background:#f6f9fa;color:#78909a;font-size:11px">{{ $en ? 'Wijha · Travel with confidence' : 'وجهة · رحلتك تبدأ بثقة' }}</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
