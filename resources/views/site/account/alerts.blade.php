{!! $opening !!}
@inject('catalog', 'App\Services\CatalogTranslations')
<form class="box form-grid price-alert-form" method="post">{!! $bookingLifecycleService->formToken() !!}
    <label>{!! $bookingLifecycleService->serviceText('العرض', 'Offer') !!}
        <select name="offer_id" required aria-label="{{ $bookingLifecycleService->serviceText('اختر العرض', 'Choose an offer') }}">
            <option value="" disabled @selected($selectedOfferId < 1)>{{ $bookingLifecycleService->serviceText('اختر العرض', 'Choose an offer') }}</option>
            @foreach($offers as $offer)
                @php
                    $offerData = (array) $offer;
                    $offerTitle = $catalog->offer($offerData, 'title');
                    $offerRoute = $offerData['kind'] === 'flight'
                        ? $catalog->offer($offerData, 'city_from') . ' → ' . $catalog->offer($offerData, 'city_to')
                        : $catalog->offer($offerData, 'city_to');
                    $offerLabel = $offerTitle . ($offerRoute !== '' ? ' · ' . $offerRoute : '');
                @endphp
                <option value="{{ (int) $offerData['id'] }}" data-kind="{{ $offerData['kind'] }}" @selected($selectedOfferId === (int) $offerData['id'])>{{ $offerLabel }}</option>
            @endforeach
        </select>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.date') !!}
        <input type="date" name="date" min="{!! date("Y-m-d") !!}"
            value="{{ $alertDate }}" required>
    </label>
    <label class="price-alert-hotel-end" @if($selectedOfferKind !== 'hotel') hidden @endif>
        {!! $bookingLifecycleService->serviceText('تاريخ المغادرة من الفندق', 'Hotel check-out date') !!}
        <input type="date" name="end" min="{{ $alertDate !== '' ? (new DateTimeImmutable($alertDate))->modify('+1 day')->format('Y-m-d') : '' }}"
            value="{{ $alertEnd }}" @if($selectedOfferKind === 'hotel') required @endif>
    </label>
    @foreach(['rooms' => 1, 'adults' => 1, 'children' => 0] as $field => $default)
        <input type="hidden" name="{{ $field }}" value="{{ $alertStay[$field] ?? $default }}">
    @endforeach
    <input type="hidden" name="stay_type" value="{{ $alertStay['stay_type'] ?? 'individual' }}">
    @foreach(['child_ages', 'room_adults', 'room_children'] as $arrayField)
        @foreach(($alertStay[$arrayField] ?? []) as $value)
            <input type="hidden" name="{{ $arrayField }}[]" value="{{ $value }}">
        @endforeach
    @endforeach
    <div class="price-alert-row">
        <label class="price-alert-field">
            <span class="price-alert-label">{!! $bookingLifecycleService->text('travel.notify_at_this_price_or_below_sar') !!}</span>
            <input type="number" name="target" min="1" step="0.01" inputmode="decimal" dir="ltr"
                @if($alertCurrentPrice !== null) max="{{ number_format(max(0, $alertCurrentPrice - 0.01), 2, '.', '') }}" data-current-price="{{ number_format($alertCurrentPrice, 2, '.', '') }}" @endif
                value="{{ $suggestedTargetPrice }}"
                placeholder="{{ $bookingLifecycleService->serviceText('مثال: 500', 'Example: 500') }}" required>
            <small class="price-alert-help">{{ $bookingLifecycleService->serviceText(
                'أدخل الحد الأعلى الذي تقبله بالريال؛ يصلك التنبيه إذا أصبح سعر العرض بهذا المبلغ أو أقل.',
                'Enter your maximum price in SAR; you will be notified when the offer price reaches this amount or lower.'
            ) }}</small>
        </label>
        <button class="btn price-alert-submit">{!! $bookingLifecycleService->text('travel.create_alert') !!}</button>
    </div>
</form>
<script>
(() => {
    const form = document.querySelector('.price-alert-form');
    if (!form) return;
    const offer = form.querySelector('[name="offer_id"]');
    const date = form.querySelector('[name="date"]');
    const target = form.querySelector('[name="target"]');
    const endLabel = form.querySelector('.price-alert-hotel-end');
    const end = form.querySelector('[name="end"]');
    const originalOffer = offer?.value || '';
    const syncHotelFields = () => {
        const isHotel = offer?.selectedOptions?.[0]?.dataset?.kind === 'hotel';
        endLabel.hidden = !isHotel;
        end.required = isHotel;
        if (isHotel && date.value) {
            const minEnd = new Date(date.value + 'T00:00:00');
            minEnd.setDate(minEnd.getDate() + 1);
            const minValue = [minEnd.getFullYear(), String(minEnd.getMonth() + 1).padStart(2, '0'), String(minEnd.getDate()).padStart(2, '0')].join('-');
            end.min = minValue;
            if (!end.value || end.value <= date.value) end.value = minValue;
        }
    };
    offer?.addEventListener('change', () => {
        syncHotelFields();
        if (offer.value !== originalOffer && target) {
            target.value = '';
            target.removeAttribute('max');
            target.removeAttribute('data-current-price');
        }
    });
    date?.addEventListener('change', syncHotelFields);
    syncHotelFields();
    if (target?.dataset.currentPrice) {
        target.max = (Number(target.dataset.currentPrice) - 0.01).toFixed(2);
    }
})();
</script>
<style>
.account-main .price-alert-form>.price-alert-row { grid-column:1/-1; display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); grid-template-rows:auto auto auto; gap:9px 16px; align-items:stretch; }
.account-main .price-alert-row .price-alert-field { display:contents; }
.account-main .price-alert-row .price-alert-label { grid-column:1; grid-row:1; display:block; margin:0; line-height:1.4; }
.account-main .price-alert-row input { grid-column:1; grid-row:2; width:100%; min-width:0; }
.account-main .price-alert-row .price-alert-help { grid-column:1; grid-row:3; }
.account-main .price-alert-row .price-alert-submit { grid-column:2; grid-row:2; align-self:stretch; height:auto; min-height:0; margin:0; padding:0 18px; }
.account-main .price-alert-form .price-alert-help { color:#708895; font-size:12px; font-weight:400; line-height:1.55; }
[data-theme=dark] .account-main .price-alert-form .price-alert-help { color:#b6cbd4; }
@media(max-width:700px) {
    .account-main .price-alert-form>.price-alert-row { grid-template-columns:minmax(0,1fr); grid-template-rows:auto auto auto auto; }
    .account-main .price-alert-row .price-alert-label { grid-column:1; grid-row:1; }
    .account-main .price-alert-row input { grid-column:1; grid-row:2; }
    .account-main .price-alert-row .price-alert-help { grid-column:1; grid-row:3; }
    .account-main .price-alert-row .price-alert-submit { grid-column:1; grid-row:4; width:100%; }
}
.price-alert-card { display:grid; gap:18px; }
.price-alert-card h3 { margin:5px 0 0; font-size:19px; }
.price-alert-card-head { display:flex; justify-content:space-between; align-items:flex-start; gap:14px; }
.price-alert-state-row { display:flex; align-items:center; gap:9px; }
.price-alert-state { display:inline-flex; padding:4px 9px; border-radius:999px; font-size:11px; font-weight:800; }
.price-alert-state.is-active { background:#e7f6ef; color:#16805b; }
.price-alert-state.is-ended { background:#f1f3f5; color:#667c89; }
.price-alert-ended-note { margin:0; padding:11px 14px; border-inline-start:3px solid #9aabb5; border-radius:9px; background:#f3f6f8; color:#667c89; font-size:13px; line-height:1.6; }
.price-alert-flight-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.price-alert-flight-fact { padding:13px 15px; border:1px solid #d8e5eb; border-radius:12px; background:#f6f9fa; }
.price-alert-flight-fact small { display:block; margin-bottom:6px; color:#708895; font-size:12px; }
.price-alert-flight-fact strong { display:block; color:#173f52; }
.price-alert-current { color:#167d69 !important; }
[data-theme=dark] .price-alert-flight-fact { border-color:#315567; background:#102b39; }
[data-theme=dark] .price-alert-flight-fact strong { color:#edf7fa; }
[data-theme=dark] .price-alert-flight-fact small { color:#a9c3ce; }
[data-theme=dark] .price-alert-state.is-active { background:#173f36; color:#83d7ae; }
[data-theme=dark] .price-alert-state.is-ended { background:#2d414d; color:#bfd0d8; }
[data-theme=dark] .price-alert-ended-note { border-color:#708a99; background:#1b3544; color:#c2d4dc; }
@media(max-width:600px) { .price-alert-flight-grid { grid-template-columns:1fr; } }
</style>
@foreach($alerts as $alert)
    @php
        $alertData = (array) $alert;
        $alertTitle = $catalog->offer($alertData, 'title');
        $alertFrom = $catalog->offer($alertData, 'city_from');
        $alertTo = $catalog->offer($alertData, 'city_to');
        $flightInfo = $alert->flightInfo ?? null;
    @endphp
    <article class="box price-alert-card">
        <div class="price-alert-card-head">
            <div>
                <div class="price-alert-state-row">
                    <small>{{ $bookingLifecycleService->serviceText('تنبيه سعر', 'Price alert') }}</small>
                    <span class="price-alert-state {{ $alert->is_ended ? 'is-ended' : 'is-active' }}">
                        {{ $alert->is_ended ? $bookingLifecycleService->serviceText('منتهٍ', 'Ended') : $bookingLifecycleService->serviceText('نشط', 'Active') }}
                    </span>
                </div>
                <h3>{{ $alertTitle }}</h3>
                @if($alert->kind === 'flight')
                    <strong dir="ltr">{{ $alertFrom }} → {{ $alertTo }}</strong>
                @endif
            </div>
            <span>{{ $alert->travel_date }}</span>
        </div>
        @if($flightInfo)
            @php
                $departure = $flightInfo['departure'];
                $arrival = $flightInfo['arrival'];
                $duration = sprintf('%02dh %02dm', intdiv((int) $flightInfo['duration'], 60), (int) $flightInfo['duration'] % 60);
                $isEnglish = $siteContextService->currentLanguage() === 'en';
            @endphp
            <div class="price-alert-flight-grid">
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('شركة الطيران ورقم الرحلة', 'Airline and flight number') }}</small>
                    <strong>{{ $isEnglish ? ($flightInfo['airline_name_en'] ?: $flightInfo['airline_name']) : $flightInfo['airline_name'] }} · <span dir="ltr">{{ $flightInfo['flight_number'] }}</span></strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('المغادرة', 'Departure') }}</small>
                    <strong>{{ $alertFrom }} ({{ $flightInfo['from'][0] }}) · <span dir="ltr">{{ $departure->format('Y-m-d H:i') }}</span></strong>
                    @if($flightInfo['from_terminal_name'] || $flightInfo['from_terminal_number'])
                        <small>{{ $bookingLifecycleService->serviceText('الصالة', 'Terminal') }}: {{ trim($flightInfo['from_terminal_name'].' '.$flightInfo['from_terminal_number']) }}</small>
                    @endif
                </div>
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('الوصول', 'Arrival') }}</small>
                    <strong>{{ $alertTo }} ({{ $flightInfo['to'][0] }}) · <span dir="ltr">{{ $arrival->format('Y-m-d H:i') }}</span></strong>
                    @if($flightInfo['to_terminal_name'] || $flightInfo['to_terminal_number'])
                        <small>{{ $bookingLifecycleService->serviceText('الصالة', 'Terminal') }}: {{ trim($flightInfo['to_terminal_name'].' '.$flightInfo['to_terminal_number']) }}</small>
                    @endif
                </div>
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('مدة الرحلة والتوقفات', 'Duration and stops') }}</small>
                    <strong>{{ $duration }} · {{ $flightInfo['stops'] === 0 ? $bookingLifecycleService->serviceText('مباشرة', 'Direct') : $bookingLifecycleService->serviceText('عدد التوقفات: ', 'Stops: ').$flightInfo['stops'] }}</strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('نوع الطائرة', 'Aircraft') }}</small>
                    <strong>{{ $flightInfo['aircraft'] }}</strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('السعر الحالي', 'Current price') }}</small>
                    <strong class="price-alert-current">{{ $alert->currentPrice !== null ? $travelBookingService->money($alert->currentPrice) : '—' }}</strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('أرسل تنبيهًا عند هذا السعر أو أقل', 'Notify me at this price or below') }}</small>
                    <strong>{{ $travelBookingService->money($alert->target_price) }}</strong>
                </div>
            </div>
        @else
            <div class="price-alert-flight-grid">
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('المدينة', 'City') }}</small>
                    <strong>{{ $alertTo }}</strong>
                </div>
                @if($alert->kind === 'hotel' && !empty($alert->hotelStay))
                    <div class="price-alert-flight-fact">
                        <small>{{ $bookingLifecycleService->serviceText('فترة الإقامة', 'Stay dates') }}</small>
                        <strong><span dir="ltr">{{ $alert->hotelStay['date'] ?? $alert->travel_date }}</span> — <span dir="ltr">{{ $alert->hotelStay['end'] ?? '—' }}</span></strong>
                    </div>
                    <div class="price-alert-flight-fact">
                        <small>{{ $bookingLifecycleService->serviceText('الغرف والضيوف', 'Rooms and guests') }}</small>
                        <strong>{{ $alert->hotelStay['rooms'] ?? 1 }} · {{ $alert->hotelStay['adults'] ?? 1 }} {{ $bookingLifecycleService->serviceText('بالغ', 'adults') }} · {{ $alert->hotelStay['children'] ?? 0 }} {{ $bookingLifecycleService->serviceText('طفل', 'children') }}</strong>
                    </div>
                    <div class="price-alert-flight-fact">
                        <small>{{ $bookingLifecycleService->serviceText('السعر الحالي للإقامة', 'Current stay price') }}</small>
                        <strong class="price-alert-current">{{ $alert->currentPrice !== null ? $travelBookingService->money($alert->currentPrice) : '—' }}</strong>
                    </div>
                @endif
                <div class="price-alert-flight-fact">
                    <small>{{ $bookingLifecycleService->serviceText('أرسل تنبيهًا عند هذا السعر أو أقل', 'Notify me at this price or below') }}</small>
                    <strong>{{ $travelBookingService->money($alert->target_price) }}</strong>
                </div>
            </div>
        @endif
        @if($alert->is_ended)
            <p class="price-alert-ended-note" role="status">{{ $alert->ended_reason }}</p>
        @endif
        <form method="post" action="{{ route('site.alert_delete', request()->query()) }}">{!! $bookingLifecycleService->formToken((int) $alert->id) !!}
            <button class="btn secondary">{!! $bookingLifecycleService->text('travel.delete_alert') !!}
            </button>
        </form>
    </article>
@endforeach
@include('site.account-ui.account-shell-close.script')
