{{-- @preserve-markup --}}
<?php $siteContextService = app(\App\Services\SiteContextService::class); ?>
<?php $travelBookingService = app(\App\Services\TravelBookingService::class); ?>
<?php $isEnglish = $siteContextService->currentLanguage() === 'en'; ?>
<?php if (!empty($sections['part-rows1'])): ?>
    <div class="hotel-stay-summary-group">
        <?php foreach ($sections['part-rows1'] as $partSection1): ?>
            {!! $partSection1['value'] !!}
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if (isset($sections['box'])): ?>
    <?php $hotel = $sections['box']['hotel']; ?>
    <?php $stay = $sections['box']['s']; ?>
    <article class="box booked-hotel-summary hotel-stay-summary-card">
        <header class="hotel-stay-summary-head">
            <div class="hotel-stay-summary-title">
                <span class="hotel-stay-summary-kicker">{{ $isEnglish ? 'HOTEL STAY' : 'تفاصيل الإقامة الفندقية' }}</span>
                <h2>{{ $hotel['title'] ?? ($isEnglish ? 'Hotel booking' : 'حجز الفندق') }}</h2>
                <p>{{ $hotel['room_name'] }} · {{ $isEnglish ? 'Room' : 'نوع الغرفة' }}</p>
            </div>
            <span class="hotel-stay-summary-status">{{ $isEnglish ? 'Reservation details' : 'بيانات الحجز' }}</span>
        </header>

        <div class="hotel-stay-summary-facts">
            <div class="hotel-stay-summary-fact hotel-stay-date-fact">
                <span class="hotel-stay-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="4" y="5" width="16" height="15" rx="3"/><path d="M8 3v4m8-4v4M4 10h16"/></svg></span>
                <div><small>{{ $isEnglish ? 'CHECK-IN' : 'الوصول' }}</small><strong dir="ltr">{{ $stay['date'] }} · {{ $hotel['property']['check_in_time'] ?? '—' }}</strong></div>
            </div>
            <div class="hotel-stay-summary-fact hotel-stay-date-fact">
                <span class="hotel-stay-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="4" y="5" width="16" height="15" rx="3"/><path d="M8 3v4m8-4v4M4 10h16"/></svg></span>
                <div><small>{{ $isEnglish ? 'CHECK-OUT' : 'المغادرة' }}</small><strong dir="ltr">{{ $stay['end'] }} · {{ $hotel['property']['check_out_time'] ?? '—' }}</strong></div>
            </div>
            <div class="hotel-stay-summary-fact">
                <span class="hotel-stay-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3"/><path d="M3.5 19v-1a5.5 5.5 0 0 1 11 0v1zM16 5.5a3 3 0 0 1 0 5.8m1 2.5a5 5 0 0 1 3.5 4.7v.5"/></svg></span>
                <div><small>{{ $isEnglish ? 'GUESTS' : 'الضيوف' }}</small><strong>{{ $stay['adults'] }} {{ $isEnglish ? 'adults' : 'بالغ' }} · {{ $stay['children'] }} {{ $isEnglish ? 'children' : 'طفل' }}</strong></div>
            </div>
            <div class="hotel-stay-summary-fact">
                <span class="hotel-stay-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3.5 19V6.5h17V19M3.5 14h17M7 14V9h5v5m3 5v-5h5"/></svg></span>
                <div><small>{{ $isEnglish ? 'ROOMS & NIGHTS' : 'الغرف والليالي' }}</small><strong>{{ $stay['rooms'] }} {{ $isEnglish ? 'rooms' : 'غرفة' }} · {{ $stay['nights'] }} {{ $isEnglish ? 'nights' : 'ليلة' }}</strong></div>
            </div>
        </div>

        <div class="hotel-stay-summary-tags">
            <span>{{ $hotel['breakfast'] ? ($isEnglish ? 'Breakfast included' : 'الإفطار مشمول') : ($isEnglish ? 'No meals included' : 'بدون وجبات') }}</span>
            <span>{{ $hotel['refundable'] ? ($isEnglish ? 'Refundable under hotel policy' : 'قابل للاسترداد حسب سياسة الفندق') : ($isEnglish ? 'Non-refundable' : 'غير قابل للاسترداد') }}</span>
            <span>{{ $stay['stay_type'] === 'family' ? ($isEnglish ? 'Family stay' : 'إقامة عائلية') : ($isEnglish ? 'Individual stay' : 'إقامة فردية') }}</span>
        </div>

        <?php if (!empty($hotel['property']['address'])): ?>
            <p class="hotel-stay-summary-address"><span aria-hidden="true">⌖</span>{{ $hotel['property']['address'] }}</p>
        <?php endif; ?>

        <?php if (!empty($stay['room_adults'])): ?>
            <section class="hotel-stay-room-allocation">
                <h3>{{ $isEnglish ? 'Guests by room' : 'توزيع الضيوف على الغرف' }}</h3>
                <div>
                    <?php foreach ($stay['room_adults'] as $roomIndex => $roomAdults): ?>
                        <span>{{ $isEnglish ? 'Room' : 'الغرفة' }} {{ $roomIndex + 1 }} · {{ $roomAdults }} {{ $isEnglish ? 'adults' : 'بالغ' }} · {{ $stay['room_children'][$roomIndex] ?? 0 }} {{ $isEnglish ? 'children' : 'طفل' }}</span>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($sections['night-rows2'])): ?>
            <details class="hotel-stay-nightly-details">
                <summary>{{ $isEnglish ? 'Nightly rate details' : 'تفاصيل السعر لكل ليلة' }}<span aria-hidden="true"></span></summary>
                <div class="hotel-stay-nightly-list">
                    <?php foreach ($sections['night-rows2'] as $nightSection2): ?>
                        <div><span>{{ $nightSection2['night']['date'] }}</span><strong>{!! $travelBookingService->money($nightSection2['night']['price']) !!} × {{ $stay['rooms'] }} {{ $isEnglish ? 'rooms' : 'غرفة' }}</strong></div>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endif; ?>

        <?php if (!empty($sections['hotel-price-breakdown']['value'])): ?>
            <div class="hotel-stay-price-section">{!! $sections['hotel-price-breakdown']['value'] !!}</div>
        <?php endif; ?>

        <strong class="hotel-stay-summary-total"><span>{{ $isEnglish ? 'Total stay price' : 'إجمالي الإقامة' }}</span><b>{!! $travelBookingService->money($hotel['quote']['total']) !!}</b></strong>
        <?php if (!empty($hotel['property']['policies'])): ?>
            <p class="hotel-stay-summary-policy"><strong>{{ $isEnglish ? 'Hotel policy' : 'سياسة الفندق' }}</strong>{{ $hotel['property']['policies'] }}</p>
        <?php endif; ?>
    </article>
<?php endif; ?>
