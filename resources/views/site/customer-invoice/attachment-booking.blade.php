@php($en = ($language ?? 'ar') === 'en')
@php($dir = $en ? 'ltr' : 'rtl')
<!doctype html>
<html lang="{{ $en ? 'en' : 'ar' }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ $en ? 'Wijha booking document' : 'مستند حجز وجهة' }}</title>
    <style>
        @page{size:A4;margin:15mm}
        *{box-sizing:border-box}
        body{margin:0;background:#fff;color:#123b4c;font-family:Arial,Tahoma,sans-serif;font-size:13px;line-height:1.6;direction:{{ $dir }}}
        .sheet{position:relative;padding:24px;border:1px solid #d4e2e8;border-radius:16px;background:#fff;overflow:hidden}
        .head{display:table;width:100%;border-bottom:4px solid #ffbd55;padding:0 0 16px}
        .head>div{display:table-cell;vertical-align:middle}
        .brand{font-size:25px;font-weight:bold;color:#123b4c}
        .mark{display:inline-block;width:38px;height:38px;margin-{{ $en ? 'right' : 'left' }}:9px;border-radius:10px;background:#ffbd55;color:#0b3045;text-align:center;line-height:38px;font-size:24px;vertical-align:middle}
        .brand small{display:block;color:#607b87;font-size:9px;letter-spacing:2px}
        .kind{text-align:{{ $en ? 'right' : 'left' }};color:#55717e}
        .kind strong{display:block;color:#123b4c;font-size:18px}
        .kind span{font-size:9px;letter-spacing:1px}
        .ref{display:table;width:100%;margin:18px 0;padding:14px 16px;border-radius:12px;background:#eaf3f5}
        .ref>div{display:table-cell;width:50%;vertical-align:middle}
        .ref>div:last-child{text-align:{{ $en ? 'right' : 'left' }}}
        .ref small,.facts small,.flight small,.people small{display:block;margin-bottom:3px;color:#55717e;font-size:11px}
        .ref strong{font-size:17px}
        .status{color:#087d62}
        .route{display:table;width:100%;table-layout:fixed;margin:18px 0;padding:16px;border:1px solid #d4e2e8;border-radius:14px;background:#f8fbfc}
        .route>div{display:table-cell;width:45%;vertical-align:middle}
        .route>div:last-child{text-align:{{ $en ? 'right' : 'left' }}}
        .route .arrow{width:10%;text-align:center;color:#c98317;font-size:24px}
        .route strong{font-size:17px}
        .facts{display:block}
        .facts>div{display:block;margin-bottom:8px;padding:12px;border:1px solid #d4e2e8;border-radius:11px;background:#f6f9fa;overflow-wrap:anywhere}
        .flight{margin:12px 0;padding:13px;border:1px solid #d4e2e8;border-radius:12px;background:#fff;page-break-inside:avoid}
        .flight h2{margin:0 0 10px;padding-bottom:7px;border-bottom:1px solid #e2ebee;font-size:14px}
        .flight-points{display:table;width:100%;table-layout:fixed}
        .flight-points>div{display:table-cell;width:50%;vertical-align:top;padding:0 8px}
        .flight-points>div+div{border-{{ $en ? 'left' : 'right' }}:1px solid #e2ebee}
        .flight-points strong{display:block;margin-bottom:4px}
        .people{margin-top:12px;padding:14px;border:1px solid #d4e2e8;border-radius:12px;background:#f6f9fa}
        .people h2{margin:0 0 10px;font-size:15px}
        .person{display:table;width:100%;padding:7px 0;border-bottom:1px solid #e2ebee}
        .person:last-child{border-bottom:0}
        .person>span{display:table-cell;vertical-align:top}
        .person>span:last-child{text-align:{{ $en ? 'left' : 'right' }}}
        .total{display:table;width:100%;margin-top:12px;padding:13px 15px;border:1px solid #f0d59e;border-radius:11px;background:#fff5df;color:#72511b}
        .total span,.total strong{display:table-cell;vertical-align:middle}
        .total strong{text-align:{{ $en ? 'right' : 'left' }};font-size:18px;white-space:nowrap;color:#123b4c}
        .notice{margin:15px 0 0;padding:13px;border:1px solid #f0d59e;border-radius:10px;background:#fff8e9;color:#694c1d;font-size:11px;line-height:1.7}
        .watermark{position:fixed;top:43%;left:0;right:0;text-align:center;color:#0b3045;font-size:54px;font-weight:bold;opacity:.045;transform:rotate(-26deg)}
    </style>
</head>
<body><main class="sheet">
    <header class="head">
        <div class="brand"><span class="mark">➤</span>{{ $en ? 'WIJHA · وجهة' : 'وجهة · WIJHA' }}<small>WIJHA TRAVEL</small></div>
        <div class="kind"><strong>{{ $en ? 'Booking document' : 'مستند الحجز' }}</strong><span>{{ $en ? 'TRAVEL RESERVATION SUMMARY' : 'ملخص حجز الرحلة' }}</span></div>
    </header>
    <div class="watermark">{{ $en ? 'DEMO · BOOKING SUMMARY' : 'تجريبي · مستند الحجز' }}</div>
    <section class="ref">
        <div><small>{{ $en ? 'Booking reference' : 'مرجع الحجز' }}</small><strong dir="ltr">{{ $booking->reference_code }}</strong></div>
        <div><small>{{ $en ? 'Booking status' : 'حالة الحجز' }}</small><strong class="status">{{ $booking->status === 'company_credit' ? ($en ? 'Confirmed on account' : 'مؤكد على حساب العميل') : ($booking->status === 'paid_demo' ? ($en ? 'Demo payment confirmed' : 'مكتمل تجريبيًا') : ($en ? 'Paid in full' : 'مدفوع بالكامل')) }}</strong></div>
    </section>
    <section class="route">
        <div><small>{{ $en ? 'Service' : 'الخدمة' }}</small><strong>{{ $en ? ($booking->offer_kind === 'hotel' ? 'Hotel stay' : 'Flight') : ($booking->offer_kind === 'hotel' ? 'إقامة فندقية' : 'رحلة طيران') }}</strong></div>
        <div class="arrow">{{ $booking->offer_kind === 'hotel' ? '◆' : '✈' }}</div>
        <div><small>{{ $en ? 'Booked service' : 'الخدمة المحجوزة' }}</small><strong>{{ $en && $booking->title_en ? $booking->title_en : $booking->offer_title }}</strong></div>
    </section>
    <section class="facts">
        @if($booking->offer_kind === 'flight')<div><small>{{ $en ? 'Route' : 'المسار' }}</small><strong>{{ $en ? ($booking->city_from_en ?: $booking->city_from) : $booking->city_from }} {{ $en ? '→' : '←' }} {{ $en ? ($booking->city_to_en ?: $booking->city_to) : $booking->city_to }}</strong></div>@else()<div><small>{{ $en ? 'Destination' : 'الوجهة' }}</small><strong>{{ $en ? ($booking->city_to_en ?: $booking->city_to) : $booking->city_to }}</strong></div>@endif()
        <div><small>{{ $en ? 'Travel date' : 'تاريخ السفر' }}</small><strong dir="ltr">{{ $booking->travel_date }}</strong></div>
        @if($booking->offer_kind === 'hotel')<div><small>{{ $en ? 'Check-out date' : 'تاريخ المغادرة' }}</small><strong dir="ltr">{{ $booking->end_date }}</strong></div>@endif()
        <div><small>{{ $en ? 'Travelers / guests' : 'المسافرون / الضيوف' }}</small><strong>{{ $booking->guests }}</strong></div>
    </section>
    @foreach($flightLegs ?? [] as $leg)
        <section class="flight">
            <h2>{{ $en ? 'Flight' : 'الرحلة' }} {{ $leg['flight_number'] }}</h2>
            <div class="flight-points">
                <div><small>{{ $en ? 'Departure' : 'المغادرة' }}</small><strong dir="ltr">{{ $leg['departure_date'] }} · {{ $leg['departure_time'] }}</strong><span>{{ $leg['from_airport'] }} ({{ $leg['from_code'] }})</span><small>{{ $en ? 'Departure terminal' : 'صالة المغادرة' }}: {{ $leg['from_terminal_name'] !== '' ? $leg['from_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}{{ $leg['from_terminal_number'] !== '' ? ' · '.$leg['from_terminal_number'] : '' }}</small></div>
                <div><small>{{ $en ? 'Arrival' : 'الوصول' }}</small><strong dir="ltr">{{ $leg['arrival_date'] }} · {{ $leg['arrival_time'] }}</strong><span>{{ $leg['to_airport'] }} ({{ $leg['to_code'] }})</span><small>{{ $en ? 'Arrival terminal' : 'صالة الوصول' }}: {{ $leg['to_terminal_name'] !== '' ? $leg['to_terminal_name'] : ($en ? 'Not specified' : 'غير محددة') }}{{ $leg['to_terminal_number'] !== '' ? ' · '.$leg['to_terminal_number'] : '' }}</small></div>
            </div>
        </section>
    @endforeach
    <section class="facts">
        <div><small>{{ $en ? 'Booking contact' : 'اسم صاحب الحجز' }}</small><strong>{{ $booking->contact_name }}</strong></div>
        <div><small>{{ $en ? 'Email' : 'البريد الإلكتروني' }}</small><strong dir="ltr">{{ $booking->contact_email }}</strong></div>
        <div><small>{{ $en ? 'Phone' : 'رقم الجوال' }}</small><strong dir="ltr">{{ $booking->contact_phone }}</strong></div>
    </section>
    @if(count($passengers))
        <section class="people">
            <h2>{{ $en ? 'Passenger / guest details' : 'بيانات المسافرين / الضيوف' }}</h2>
            @foreach($passengers as $person)
                <div class="person"><span><b>{{ $person['name'] }}</b>@if($person['passport'] !== '')<small>{{ $en ? 'Passport number' : 'رقم الجواز' }}: <b dir="ltr">{{ $person['passport'] }}</b></small>@endif()</span><span>{{ $loop->iteration }}</span></div>
            @endforeach
        </section>
    @endif()
    <div class="total"><span>{{ $en ? 'Booking total' : 'إجمالي الحجز' }}</span><strong dir="ltr">{{ number_format((float) $booking->total, 2) }} {{ $en ? 'SAR' : 'ر.س' }}</strong></div>
    <p class="notice">{{ $en ? 'Demonstration booking document only. It is not an airline-issued ticket or boarding pass, and does not replace the carrier’s confirmation.' : 'مستند حجز تجريبي فقط؛ ليس تذكرة صادرة من شركة الطيران أو بطاقة صعود، ولا يحل محل تأكيد الناقل.' }}</p>
</main></body></html>
