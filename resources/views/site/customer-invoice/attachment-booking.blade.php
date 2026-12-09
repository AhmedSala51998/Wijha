<!doctype html>
@php
    $en = ($language ?? 'ar') === 'en';
    $dir = $en ? 'ltr' : 'rtl';
    $isHotel = ($booking->offer_kind ?? '') === 'hotel';
    $reference = (string) ($booking->reference_code ?? $invoice['reference_code'] ?? '');
    $title = $en
        ? (string) ($booking->title_en ?? $invoice['service_title_en'] ?? $booking->offer_title ?? '')
        : (string) ($booking->offer_title ?? $invoice['service_title'] ?? '');
    $flightLegs = is_array($flightLegs ?? null) ? $flightLegs : [];
    $passengers = is_array($passengers ?? null) ? $passengers : [];
    $status = $invoice['status_en'] ?? ($en ? 'Confirmed' : ($invoice['status'] ?? 'مؤكد'));
@endphp
<html lang="{{ $en ? 'en' : 'ar' }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ $en ? 'Wijha booking itinerary' : 'تفاصيل حجز وجهة' }}</title>
    <style>
        @page { size: A4; margin: 12mm 13mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #15384a; background: #fff; font-family: dejavusans, sans-serif; font-size: 10pt; line-height: 1.55; }
        .sheet { width: 100%; }
        .hero { width: 100%; border-collapse: collapse; background: #0b3044; color: #fff; border-bottom: 4px solid #08a0a9; }
        .hero td { padding: 17px 18px; vertical-align: middle; }
        .brand-cell { width: 72px; }
        .brand-mark { width: 54px; height: 54px; }
        .brand-name { color: #ffc15b; font-size: 17pt; font-weight: bold; }
        .brand-sub { color: #c8dbe3; font-size: 8pt; }
        .hero-title { text-align: {{ $en ? 'left' : 'right' }}; }
        .hero-title h1 { margin: 0 0 3px; color: #fff; font-size: 19pt; }
        .hero-title p { margin: 0; color: #d3e4e9; font-size: 9pt; }
        .hero-badge { display: inline-block; margin-top: 8px; padding: 4px 10px; border: 1px solid #65d2b0; border-radius: 14px; color: #d8fff1; font-size: 8pt; }
        .intro { margin: 13px 0; color: #506c79; font-size: 9pt; }
        .summary { width: 100%; margin: 0 0 14px; border-collapse: collapse; table-layout: fixed; }
        .summary td { width: 50%; padding: 11px 13px; border: 1px solid #d8e5ea; background: #f5f9fa; vertical-align: top; }
        .summary-label, .eyebrow { display: block; margin-bottom: 3px; color: #66818d; font-size: 8pt; }
        .summary-value { color: #15384a; font-size: 11pt; font-weight: bold; }
        .section-title { margin: 16px 0 8px; color: #10374b; font-size: 12pt; }
        .flight-card { margin: 0 0 10px; border: 1px solid #cbdde4; border-radius: 8px; page-break-inside: avoid; }
        .flight-head { width: 100%; border-collapse: collapse; background: #edf5f7; }
        .flight-head td { padding: 9px 12px; }
        .flight-head strong { color: #15384a; font-size: 10pt; }
        .flight-head .flight-no { text-align: {{ $en ? 'left' : 'right' }}; color: #087f91; }
        .route { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .route td { width: 43%; padding: 13px 12px; vertical-align: top; }
        .route .route-mid { width: 14%; padding: 19px 2px; text-align: center; vertical-align: middle; }
        .route-code { color: #0b3044; font-size: 21pt; font-weight: bold; line-height: 1.2; }
        .route-time { margin-top: 4px; color: #087f91; font-size: 12pt; font-weight: bold; }
        .route-place { margin-top: 3px; color: #274d5e; font-size: 9pt; }
        .route-date { margin-top: 5px; color: #526f7c; font-size: 8pt; }
        .terminal { margin-top: 5px; color: #526f7c; font-size: 8pt; }
        .plane { width: 30px; height: 30px; }
        .hotel-card, .passenger-card, .contact-card { padding: 12px 14px; border: 1px solid #d8e5ea; background: #f7fafb; page-break-inside: avoid; }
        .hotel-destination { color: #0b3044; font-size: 17pt; font-weight: bold; }
        .hotel-title { margin-top: 3px; color: #526f7c; }
        .facts { width: 100%; margin-top: 10px; border-collapse: collapse; }
        .facts td { width: 50%; padding: 7px 8px; border-top: 1px solid #e0eaee; }
        .passenger-table { width: 100%; border-collapse: collapse; }
        .passenger-table th { padding: 8px 10px; background: #eaf2f5; color: #365b6b; text-align: {{ $en ? 'left' : 'right' }}; font-size: 8pt; }
        .passenger-table td { padding: 8px 10px; border-top: 1px solid #dce7eb; color: #15384a; }
        .lower { width: 100%; margin-top: 13px; border-collapse: collapse; }
        .lower td { width: 50%; padding: 10px 12px; border: 1px solid #d8e5ea; background: #f7fafb; vertical-align: top; }
        .price { color: #0b3044; font-size: 14pt; font-weight: bold; }
        .footer { margin-top: 14px; padding: 9px 11px; border-{{ $en ? 'left' : 'right' }}: 3px solid #e5a93e; background: #fff8e9; color: #68552c; font-size: 8pt; }
        .ltr { direction: ltr; unicode-bidi: embed; }
        .muted { color: #69818d; }
    </style>
</head>
<body>
<div class="sheet">
    <table class="hero" role="presentation"><tr>
        <td class="brand-cell">
            <svg class="brand-mark" xmlns="http://www.w3.org/2000/svg" width="54" height="54" viewBox="0 0 54 54" aria-hidden="true">
                <rect width="54" height="54" rx="14" fill="#ffc15b"/>
                <path d="M10 34 44 10 32 45 25 30Z" fill="#0b3044"/>
                <circle cx="17" cy="16" r="2.5" fill="#0b3044"/>
            </svg>
        </td>
        <td>
            <div class="brand-name">WIJHA <span dir="rtl">· وجهة</span></div>
            <div class="brand-sub">{{ $en ? 'Travel made clear' : 'رحلتك تبدأ بوضوح' }}</div>
        </td>
        <td class="hero-title">
            <h1>{{ $en ? 'Booking itinerary' : 'مستند الحجز' }}</h1>
            <p>{{ $en ? 'Your trip details at a glance' : 'تفاصيل رحلتك في مستند واحد' }}</p>
            <span class="hero-badge">{{ $status }}</span>
        </td>
    </tr></table>

    <p class="intro">{{ $en ? 'Keep this document with you and use the booking reference when contacting Wijha.' : 'احتفظ بهذا المستند واستخدم مرجع الحجز عند التواصل مع وجهة.' }}</p>

    <table class="summary" role="presentation"><tr>
        <td><span class="summary-label">{{ $en ? 'Booking reference' : 'مرجع الحجز' }}</span><span class="summary-value ltr">{{ $reference }}</span></td>
        <td><span class="summary-label">{{ $en ? 'Traveler / lead guest' : 'المسافر / صاحب الحجز' }}</span><span class="summary-value">{{ $invoice['customer_name'] ?? '' }}</span></td>
    </tr><tr>
        <td><span class="summary-label">{{ $en ? 'Service' : 'الخدمة' }}</span><span class="summary-value">{{ $isHotel ? ($en ? 'Hotel stay' : 'إقامة فندقية') : ($en ? 'Flight' : 'رحلة طيران') }}</span></td>
        <td><span class="summary-label">{{ $en ? 'Booking status' : 'حالة الحجز' }}</span><span class="summary-value">{{ $status }}</span></td>
    </tr></table>

    @if($isHotel)
        <h2 class="section-title">{{ $en ? 'Stay details' : 'تفاصيل الإقامة' }}</h2>
        <div class="hotel-card">
            <div class="hotel-destination">{{ $en ? ($booking->city_to_en ?? $booking->city_to ?? '') : ($booking->city_to ?? '') }}</div>
            <div class="hotel-title">{{ $title }}</div>
            <table class="facts" role="presentation"><tr>
                <td><span class="eyebrow">{{ $en ? 'Check-in' : 'تاريخ الوصول' }}</span><strong class="ltr">{{ $booking->travel_date ?? '' }}</strong></td>
                <td><span class="eyebrow">{{ $en ? 'Check-out' : 'تاريخ المغادرة' }}</span><strong class="ltr">{{ $booking->end_date ?? '' }}</strong></td>
            </tr><tr>
                <td><span class="eyebrow">{{ $en ? 'Guests' : 'عدد الضيوف' }}</span><strong>{{ (int) ($booking->guests ?? 1) }}</strong></td>
                <td><span class="eyebrow">{{ $en ? 'Provider' : 'مزود الخدمة' }}</span><strong>{{ $invoice['supplier_name'] ?? '' }}</strong></td>
            </tr></table>
        </div>
    @else
        <h2 class="section-title">{{ $en ? 'Flight itinerary' : 'مسار الرحلة' }}</h2>
        @forelse($flightLegs as $leg)
            <div class="flight-card">
                <table class="flight-head" role="presentation"><tr>
                    <td><strong>{{ $leg['airline'] !== '' ? $leg['airline'] : ($invoice['supplier_name'] ?? ($en ? 'Airline' : 'شركة الطيران')) }}</strong></td>
                    <td class="flight-no"><span class="eyebrow" style="display:inline">{{ $en ? 'Flight' : 'رقم الرحلة' }}</span> <strong class="ltr">{{ $leg['flight_number'] !== '' ? $leg['flight_number'] : '—' }}</strong></td>
                </tr></table>
                <table class="route" role="presentation"><tr>
                    <td>
                        <span class="eyebrow">{{ $en ? 'Departure' : 'المغادرة' }}</span>
                        <div class="route-code ltr">{{ $leg['from_code'] ?: '—' }}</div>
                        <div class="route-time ltr">{{ $leg['departure_time'] ?: '—' }}</div>
                        <div class="route-place">{{ $leg['from_airport'] ?: '' }}</div>
                        <div class="route-date ltr">{{ $leg['departure_date'] ?: '' }}</div>
                        @if(($leg['from_terminal_name'] ?? '') !== '' || ($leg['from_terminal_number'] ?? '') !== '')
                            <div class="terminal">{{ $en ? 'Terminal' : 'الصالة' }}: {{ trim(($leg['from_terminal_name'] ?? '').' '.($leg['from_terminal_number'] ?? '')) }}</div>
                        @endif
                    </td>
                    <td class="route-mid">
                        <svg class="plane" xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
                            <circle cx="16" cy="16" r="15" fill="#e1f2f3"/>
                            <path d="m7 17 8.1-1.5 5.1-8.1c.7-1.1 2.4-.4 2 1l-2.2 7.1 5.4 2.3c1 .4.8 1.9-.3 2l-6.3.2-3.5 5.4c-.6.9-2 .5-2-.6l.2-5.1-5.8-.2c-1.1 0-1.7-1.7-.7-2.5Z" fill="#087f91"/>
                        </svg>
                    </td>
                    <td>
                        <span class="eyebrow">{{ $en ? 'Arrival' : 'الوصول' }}</span>
                        <div class="route-code ltr">{{ $leg['to_code'] ?: '—' }}</div>
                        <div class="route-time ltr">{{ $leg['arrival_time'] ?: '—' }}</div>
                        <div class="route-place">{{ $leg['to_airport'] ?: '' }}</div>
                        <div class="route-date ltr">{{ $leg['arrival_date'] ?: '' }}</div>
                        @if(($leg['to_terminal_name'] ?? '') !== '' || ($leg['to_terminal_number'] ?? '') !== '')
                            <div class="terminal">{{ $en ? 'Terminal' : 'الصالة' }}: {{ trim(($leg['to_terminal_name'] ?? '').' '.($leg['to_terminal_number'] ?? '')) }}</div>
                        @endif
                    </td>
                </tr></table>
            </div>
        @empty
            <div class="hotel-card">
                <span class="summary-label">{{ $en ? 'Route' : 'المسار' }}</span>
                <strong>{{ $en ? ($invoice['route_or_location_en'] ?? '') : ($invoice['route_or_location'] ?? '') }}</strong>
                <table class="facts" role="presentation"><tr>
                    <td><span class="eyebrow">{{ $en ? 'Travel date' : 'تاريخ السفر' }}</span><strong class="ltr">{{ $booking->travel_date ?? '' }}</strong></td>
                    <td><span class="eyebrow">{{ $en ? 'Travelers' : 'عدد المسافرين' }}</span><strong>{{ (int) ($booking->guests ?? 1) }}</strong></td>
                </tr></table>
            </div>
        @endforelse
    @endif

    @if(count($passengers))
        <h2 class="section-title">{{ $en ? 'Travelers' : 'المسافرون' }}</h2>
        <div class="passenger-card">
            <table class="passenger-table"><thead><tr><th style="width:12%">#</th><th>{{ $en ? 'Full name' : 'الاسم الكامل' }}</th></tr></thead><tbody>
                @foreach($passengers as $index => $passenger)
                    @if(trim((string) ($passenger['name'] ?? '')) !== '')
                        <tr><td class="ltr">{{ $index + 1 }}</td><td>{{ $passenger['name'] }}</td></tr>
                    @endif
                @endforeach
            </tbody></table>
        </div>
    @endif

    <table class="lower" role="presentation"><tr>
        <td><span class="eyebrow">{{ $en ? 'Booking total' : 'إجمالي الحجز' }}</span><span class="price">{{ number_format((float) ($invoice['grand_total'] ?? 0), 2) }} {{ $en ? 'SAR' : 'ر.س' }}</span></td>
        <td><span class="eyebrow">{{ $en ? 'Issued on' : 'تاريخ الإصدار' }}</span><strong class="ltr">{{ $invoice['issue_date'] ?? '' }}</strong><br><span class="muted">{{ $en ? 'Wijha customer document' : 'مستند عميل صادر من وجهة' }}</span></td>
    </tr></table>

    <div class="footer">{{ $en ? 'This document confirms the booking made through Wijha. It is not an airline-issued ticket or boarding pass. Please follow the airline’s check-in and travel requirements.' : 'هذا المستند يؤكد الحجز عبر وجهة، ولا يُعد تذكرة صادرة من شركة الطيران أو بطاقة صعود للطائرة. يرجى الالتزام بمتطلبات تسجيل الوصول والسفر الخاصة بشركة الطيران.' }}</div>
</div>
</body>
</html>
