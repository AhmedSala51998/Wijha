{!! $opening !!}
@inject('catalog', 'App\\Services\\CatalogTranslations')
<div class="favorite-grid">
    @foreach($favorites as $offer)
        @php
            $flightInfo = $offer['flight_info'] ?? null;
            $flightSchedule = $offer['flight_schedule'] ?? [];
            $isEnglish = $siteContextService->currentLanguage() === 'en';
            $offerTitle = $catalog->offer($offer, 'title');
            $description = $catalog->offer($offer, 'description');
        @endphp
        <article class="box favorite-offer-card">
            <header class="favorite-offer-heading">
                <div class="favorite-offer-title">
                    <span class="favorite-offer-kind">{{ $bookingLifecycleService->serviceText($flightInfo ? 'رحلة طيران' : 'إقامة فندقية', $flightInfo ? 'Flight' : 'Hotel stay') }}</span>
                    <h2>{{ $offerTitle }}</h2>
                    @if($description !== '')<p class="favorite-offer-description">{{ $description }}</p>@endif
                </div>
                <div class="favorite-offer-price-box">
                    <small>{{ $bookingLifecycleService->serviceText('السعر يبدأ من', 'Starting price') }}</small>
                    <strong>{!! $travelBookingService->money($offer['price']) !!}</strong>
                </div>
            </header>
            @if(!empty($offer['is_unavailable']))
                <div class="favorite-offer-unavailable" role="status">
                    <span class="favorite-offer-unavailable-dot" aria-hidden="true"></span>
                    <span>{{ $offer['unavailable_reason'] }}</span>
                </div>
            @endif
            @if(!empty($offer['favorite_missing']))
                <p class="favorite-offer-missing-note">{{ $bookingLifecycleService->serviceText('لم تعد تفاصيل هذا العرض موجودة، ويمكنك إزالة بطاقته من المفضلة.', 'This offer’s details are no longer available. You can remove its card from favorites.') }}</p>
            @endif
            @if($flightInfo)
                @php
                    $departure = $flightInfo['departure'];
                    $arrival = $flightInfo['arrival'];
                    $duration = sprintf('%02dh %02dm', intdiv((int) $flightInfo['duration'], 60), (int) $flightInfo['duration'] % 60);
                    $fromCity = $catalog->offer($offer, 'city_from');
                    $toCity = $catalog->offer($offer, 'city_to');
                    $weekdays = [
                        1 => $bookingLifecycleService->serviceText('الاثنين', 'Monday'),
                        2 => $bookingLifecycleService->serviceText('الثلاثاء', 'Tuesday'),
                        3 => $bookingLifecycleService->serviceText('الأربعاء', 'Wednesday'),
                        4 => $bookingLifecycleService->serviceText('الخميس', 'Thursday'),
                        5 => $bookingLifecycleService->serviceText('الجمعة', 'Friday'),
                        6 => $bookingLifecycleService->serviceText('السبت', 'Saturday'),
                        7 => $bookingLifecycleService->serviceText('الأحد', 'Sunday'),
                    ];
                    $operatingDays = array_map(static fn ($day) => $weekdays[(int) $day] ?? '', $flightSchedule['weekdays'] ?? []);
                    $airlineName = $isEnglish ? ($flightInfo['airline_name_en'] ?: $flightInfo['airline_name']) : $flightInfo['airline_name'];
                @endphp
                <div class="favorite-flight-details">
                    <div class="favorite-flight-route">
                        <div>
                            <small>{{ $bookingLifecycleService->serviceText('المغادرة', 'Departure') }}</small>
                            <strong>{{ $fromCity }} <bdi dir="ltr">({{ $flightInfo['from'][0] }})</bdi></strong>
                            <span dir="ltr">{{ $departure->format('Y-m-d H:i') }}</span>
                            @if($flightInfo['from_terminal_name'] || $flightInfo['from_terminal_number'])
                                <small>{{ $bookingLifecycleService->serviceText('الصالة', 'Terminal') }}: {{ trim($flightInfo['from_terminal_name'].' '.$flightInfo['from_terminal_number']) }}</small>
                            @endif
                        </div>
                        <div class="favorite-flight-route-line">
                            {{ $duration }} · {{ $flightInfo['stops'] === 0 ? $bookingLifecycleService->serviceText('مباشرة', 'Direct') : $bookingLifecycleService->serviceText('التوقفات: ', 'Stops: ').$flightInfo['stops'] }}
                            @if($flightInfo['stops'] > 0)<small>{{ $flightInfo['stop_airport'] }}</small>@endif
                        </div>
                        <div>
                            <small>{{ $bookingLifecycleService->serviceText('الوصول', 'Arrival') }}</small>
                            <strong>{{ $toCity }} <bdi dir="ltr">({{ $flightInfo['to'][0] }})</bdi></strong>
                            <span dir="ltr">{{ $arrival->format('Y-m-d H:i') }}</span>
                            @if($flightInfo['to_terminal_name'] || $flightInfo['to_terminal_number'])
                                <small>{{ $bookingLifecycleService->serviceText('الصالة', 'Terminal') }}: {{ trim($flightInfo['to_terminal_name'].' '.$flightInfo['to_terminal_number']) }}</small>
                            @endif
                        </div>
                    </div>
                    <div class="favorite-flight-facts">
                        <div><small>{{ $bookingLifecycleService->serviceText('شركة الطيران', 'Airline') }}</small><strong>{{ $airlineName }}</strong></div>
                        <div><small>{{ $bookingLifecycleService->serviceText('رقم الرحلة', 'Flight number') }}</small><strong dir="ltr">{{ $flightInfo['flight_number'] }}</strong></div>
                        <div><small>{{ $bookingLifecycleService->serviceText('نوع الطائرة', 'Aircraft') }}</small><strong>{{ $flightInfo['aircraft'] }}</strong></div>
                        <div><small>{{ $bookingLifecycleService->serviceText('السعة', 'Capacity') }}</small><strong>{{ (int) ($offer['seat_capacity'] ?? 0) }}</strong></div>
                        <div class="favorite-flight-schedule">
                            <small>{{ $bookingLifecycleService->serviceText('جدول التشغيل', 'Operating schedule') }}</small>
                            @if(($flightSchedule['type'] ?? '') === 'single')
                                <strong>{{ $bookingLifecycleService->serviceText('رحلة بتاريخ', 'Single flight on') }} {{ $flightSchedule['date'] ?? '—' }}</strong>
                            @elseif(($flightSchedule['type'] ?? '') === 'recurring')
                                <strong>{{ $flightSchedule['start_date'] ?? '—' }} — {{ $flightSchedule['end_date'] ?? '—' }}</strong>
                                @if($operatingDays)<span>{{ implode('، ', $operatingDays) }}</span>@endif
                            @else
                                <strong>{{ $bookingLifecycleService->serviceText('غير محدد', 'Not specified') }}</strong>
                            @endif
                            @if($offer['next_flight_date'])<span>{{ $bookingLifecycleService->serviceText('أقرب موعد قادم', 'Next scheduled flight') }}: {{ $offer['next_flight_date'] }}</span>@endif
                        </div>
                    </div>
                </div>
            @endif
            @if(!empty($offer['is_unavailable']))
                <footer class="favorite-offer-actions favorite-offer-actions-unavailable">
                    <span class="favorite-offer-ended-label">{{ $bookingLifecycleService->serviceText('غير متاحة للحجز', 'Unavailable for booking') }}</span>
                    <form method="post" action="/favorites">{!! $bookingLifecycleService->formToken((int) $offer['id']) !!}
                        <button class="btn secondary" type="submit">{{ $bookingLifecycleService->serviceText('إزالة من المفضلة', 'Remove from favorites') }}</button>
                    </form>
                </footer>
            @else
                <footer class="favorite-offer-actions">
                    <a class="btn" href="{{ $siteContextService->url('/offer', ['slug' => $travelBookingService->publicOfferSlug((int) $offer['id'])]) }}">{!! $bookingLifecycleService->text('travel.view') !!}</a>
                    {!! $travelAccountService->offerActions((int) $offer['id'], $offer['next_flight_date'] ?? null, $offer['hotel_alert_stay'] ?? []) !!}
                </footer>
            @endif
        </article>
    @endforeach
</div>
<style>
.favorite-grid { grid-template-columns:minmax(0,1fr); gap:18px; align-items:stretch; }
.favorite-grid>.box.favorite-offer-card { display:flex; flex-direction:column; grid-template-columns:minmax(0,1fr); gap:18px; min-width:0; margin:0; padding:22px; border-radius:20px; }
.favorite-grid>.box.favorite-offer-card>.favorite-offer-heading { display:flex; width:100%; box-sizing:border-box; justify-content:space-between; align-items:flex-start; gap:20px; margin:0; padding:0 0 16px; border-bottom:1px solid #dce7ec; border-radius:0; background:transparent!important; color:inherit!important; box-shadow:none!important; }
.favorite-offer-title { min-width:0; }
.favorite-offer-kind { display:inline-flex; padding:5px 10px; border-radius:999px; background:#eaf4f7; color:#14647d; font-size:11px; font-weight:800; }
.favorite-grid .favorite-offer-card h2 { margin:8px 0 0; font-size:20px; line-height:1.45; }
.favorite-offer-description { margin:7px 0 0; color:#708895; line-height:1.65; font-size:13px; }
.favorite-offer-price-box { display:grid; gap:4px; flex:0 0 auto; text-align:end; padding:10px 14px; border:1px solid #e5edf1; border-radius:13px; background:#f7fafb; }
.favorite-offer-price-box small { color:#718894; font-size:11px; }
.favorite-offer-price-box strong { color:#14647d; font-size:20px; white-space:nowrap; }
.favorite-flight-details { display:grid; gap:12px; }
.favorite-flight-route { display:grid; grid-template-columns:minmax(0,1fr) auto minmax(0,1fr); align-items:center; gap:18px; padding:18px; border:1px solid #d8e5eb; border-radius:16px; background:#f6f9fa; }
.favorite-flight-route>div:not(.favorite-flight-route-line) { display:grid; gap:5px; }
.favorite-flight-route>div:last-child { text-align:end; }
.favorite-flight-route small,.favorite-flight-facts small { color:#708895; font-size:12px; }
.favorite-flight-route strong { color:#173f52; }
.favorite-flight-route span,.favorite-flight-facts span { color:#476b7d; font-size:13px; }
.favorite-flight-route-line { color:#708895; font-size:12px; text-align:center; white-space:nowrap; }
.favorite-flight-route-line small { display:block; margin-top:5px; }
.favorite-flight-facts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
.favorite-flight-facts>div { display:grid; gap:5px; padding:12px 14px; border:1px solid #d8e5eb; border-radius:12px; background:#f6f9fa; }
.favorite-flight-facts strong { color:#173f52; }
.favorite-grid>.box.favorite-offer-card>.favorite-offer-actions { display:flex; width:100%; box-sizing:border-box; align-items:center; justify-content:space-between; gap:14px; margin:0!important; padding:16px 0 0; border-top:1px solid #dce7ec; border-radius:0; background:transparent!important; color:inherit!important; box-shadow:none!important; }
.favorite-offer-unavailable { display:flex; align-items:center; gap:9px; width:fit-content; max-width:100%; padding:8px 12px; border:1px solid #efcf9c; border-radius:999px; background:#fff7e9; color:#8a5a17; font-size:13px; font-weight:700; }
.favorite-offer-unavailable-dot { width:8px; height:8px; flex:0 0 8px; border-radius:50%; background:#d79732; }
.favorite-offer-missing-note { margin:0; color:#708895; font-size:13px; line-height:1.7; }
.favorite-offer-actions-unavailable form { margin:0; }
.favorite-offer-ended-label { color:#7892a2; font-size:13px; font-weight:700; }
.favorite-grid>.favorite-offer-card>.favorite-offer-actions>.btn { display:inline-flex; width:auto; min-height:42px; align-items:center; justify-content:center; align-self:auto; padding:10px 22px; border-radius:11px; white-space:nowrap; }
.favorite-offer-actions .profile-actions { flex:1 1 auto; min-width:0; padding-top:0; border-top:0; }
[data-theme=dark] .favorite-grid>.box.favorite-offer-card>.favorite-offer-heading,[data-theme=dark] .favorite-grid>.box.favorite-offer-card>.favorite-offer-actions { border-color:#365264; }
[data-theme=dark] .favorite-offer-kind { background:#163c4b; color:#9bd4e5; }
[data-theme=dark] .favorite-offer-price-box { border-color:#365264; background:#102b39; }
[data-theme=dark] .favorite-offer-price-box small { color:#a9c3ce; }
[data-theme=dark] .favorite-offer-price-box strong { color:#b2dbe7; }
[data-theme=dark] .favorite-offer-card .favorite-offer-description { color:#b6cbd4; }
[data-theme=dark] .favorite-offer-unavailable { border-color:#70572e; background:#3d3323; color:#f0c981; }
[data-theme=dark] .favorite-offer-unavailable-dot { background:#f0b84f; }
[data-theme=dark] .favorite-offer-missing-note,[data-theme=dark] .favorite-offer-ended-label { color:#a9c3ce; }
[data-theme=dark] .favorite-flight-route,[data-theme=dark] .favorite-flight-facts>div { border-color:#315567; background:#102b39; }
[data-theme=dark] .favorite-flight-route strong,[data-theme=dark] .favorite-flight-facts strong { color:#edf7fa; }
[data-theme=dark] .favorite-flight-route small,[data-theme=dark] .favorite-flight-facts small { color:#a9c3ce; }
[data-theme=dark] .favorite-flight-route span,[data-theme=dark] .favorite-flight-facts span { color:#c1d6df; }
@media(max-width:700px) { .favorite-grid>.box.favorite-offer-card { padding:16px; } .favorite-grid>.box.favorite-offer-card>.favorite-offer-heading { flex-direction:column; } .favorite-offer-price-box { align-self:stretch; text-align:start; } .favorite-grid>.box.favorite-offer-card>.favorite-offer-actions { flex-direction:column; align-items:stretch; } .favorite-grid>.favorite-offer-card>.favorite-offer-actions>.btn { width:100%; } .favorite-offer-actions .profile-actions { width:100%; } }
@media(max-width:600px) { .favorite-flight-route { grid-template-columns:1fr; } .favorite-flight-route-line { text-align:start; } .favorite-flight-route>div:last-child { text-align:start; } .favorite-flight-facts { grid-template-columns:1fr; } }
</style>
@if($favorites->isEmpty())
    <div class="box account-empty">
        <h2>{!! $bookingLifecycleService->text('travel.start_saving_your_favorite_trips') !!}</h2>
        <p>{!! $bookingLifecycleService->text('travel.use_the_heart_on_the_home_page_or_search_results_to_find_your_saved_trips_here') !!}</p>
        <a class="btn" href="/">{!! $bookingLifecycleService->text('travel.explore_flights') !!}</a>
    </div>
@endif
@include('site.account-ui.account-shell-close.script')
