{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<section class="booked-flight-leg booked-flight-leg-card">
    <div class="booked-flight-leg-head">
        <div>
            <span class="booked-flight-leg-index">{{ $isEnglish ? 'Flight' : 'الرحلة' }} {!! $n + 1 !!}
            </span>
            <h3>{{ $airline }}
            </h3>
        </div>
        <div class="booked-flight-leg-meta">
            <strong dir="ltr">{{ $flightNumber }}
            </strong>
            <span>{{ $isEnglish
                ? $catalog->display($fareName, $fare['name_en'] ?? null)
                : (preg_match('/\\p{Arabic}/u', $fareName) ? $fareName : match($leg['fare_key'] ?? '') {
                    'light' => 'لايت',
                    'standard' => 'ستاندرد',
                    'value' => 'فاليو',
                    'flex' => 'مرن',
                    default => $fareName,
                }) }}
            </span>
        </div>
    </div>
<div class="booked-flight-journey">
    <div class="booked-flight-point">
        <small>{{ $isEnglish ? 'Departure' : 'المغادرة' }}
        </small>
        <strong>{{ $flightsService->flightTime($departure) }}
        </strong>
        <b dir="ltr">{{ $leg['from'] ?? '' }}
        </b>
        <span>{{ $fromAirportName }}</span>
        <time>{{ $departure->format('Y-m-d') }}
        </time>
        <small>{{ $isEnglish ? 'Departure terminal: ' : 'صالة المغادرة: ' }}{{ $leg['from_terminal_name'] ?: ($isEnglish ? 'Not specified' : 'غير محددة') }}
            @if(!empty($leg['from_terminal_number'])) · {{ $isEnglish ? 'No.' : 'رقم' }} {{ $leg['from_terminal_number'] }}@endif
        </small>
    </div>
<div class="booked-flight-route-line">
    <span>{{ $duration }}
    </span>
    <div>
        <i>
        </i>
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path 
                d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 
                19v-5.5L21 16Z"/>
        </svg>
        <i>
        </i>
    </div>
    <small>{{ (int) ($leg['stops'] ?? 0) === 0
        ? ($isEnglish ? 'Nonstop' : 'مباشرة')
        : ($isEnglish ? (int) $leg['stops'].' stop(s)' : 'توقف '.(int) $leg['stops']) }}
    </small>
</div>
<div class="booked-flight-point">
    <small>{{ $isEnglish ? 'Arrival' : 'الوصول' }}
    </small>
    <strong>{{ $flightsService->flightTime($arrival) }}
    </strong>
    <b dir="ltr">{{ $leg['to'] ?? '' }}
    </b>
    <span>{{ $toAirportName }}</span>
    <time>{{ $arrival->format('Y-m-d') }}
    </time>
    <small>{{ $isEnglish ? 'Arrival terminal: ' : 'صالة الوصول: ' }}{{ $leg['to_terminal_name'] ?: ($isEnglish ? 'Not specified' : 'غير محددة') }}
        @if(!empty($leg['to_terminal_number'])) · {{ $isEnglish ? 'No.' : 'رقم' }} {{ $leg['to_terminal_number'] }}@endif
    </small>
</div>
</div>
<div class="booked-flight-leg-facts">
    <div>
        <small>{{ $isEnglish ? 'Flight duration' : 'مدة الرحلة' }}
        </small>
        <strong>{{ $duration }}
        </strong>
    </div>
    <div>
        <small>{{ $isEnglish ? 'Fare class' : 'فئة التذكرة' }}
        </small>
        <strong>{{ $isEnglish
            ? $catalog->display($fareName, $fare['name_en'] ?? null)
            : (preg_match('/\\p{Arabic}/u', $fareName) ? $fareName : match($leg['fare_key'] ?? '') {
                'light' => 'لايت',
                'standard' => 'ستاندرد',
                'value' => 'فاليو',
                'flex' => 'مرن',
                default => $fareName,
            }) }}
        </strong>
    </div>
</div>
<div class="booked-flight-facts">{!! $bookedFlightLegFacts($leg) !!}
</div>
<div class="booked-flight-policy">{{ $catalog->display($fare['cancel'] ?? '', $fare['cancel_en'] ?? null) }}
    <span aria-hidden="true">·
    </span>{{ $catalog->display($fare['change'] ?? '', $fare['change_en'] ?? null) }}
    <span aria-hidden="true">·
    </span>{{ $catalog->display($fare['seat'] ?? '', $fare['seat_en'] ?? null) }}
</div>
</section>
