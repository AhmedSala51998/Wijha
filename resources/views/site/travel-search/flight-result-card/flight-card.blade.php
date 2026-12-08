{{-- @preserve-markup --}}
  
<article class="flight-card" data-flight-id="{!! $o['id'] !!}" 
    data-price="{!! min(array_column($fares, 'price')) !!}" data-bag-price="{!! $bagPrice !!}" 
    data-has-baggage="{!! $bagFares ? 1 : 0 !!}" data-duration="{!! $f['duration'] !!}" 
    data-stops="{!! $f['stops'] !!}" data-airline="{{ $f['airline'] }}" 
    data-airlines="{{ implode(',', $f['airline_codes']) }}" 
    data-depart-slot="{!! intdiv((int) $f['departure']->format('H'), 6) !!}" 
    data-arrive-slot="{!! intdiv((int) $f['arrival']->format('H'), 6) !!}" 
    data-depart-airport="{{ $f['from'][0] }}" data-arrive-airport="{{ $f['to'][0] }}">{!! "\n   " !!}
    <div class="flight-card-row">{!! "\n    " !!}
        <div class="flight-brand-route">{!! $flightConnectionsService->flightCarrierLogos($f) !!}
            <div>
                <div class="flight-airline-heading">
                    <span 
                        class="flight-airline-name">{{ $f['segments'] ? implode(' + ', 
                        array_unique(array_column($f['segments'], 'airline_name'))) : $f['airline_name'] }}
                    </span>{!! $travelAccountService->flightCardUtilities((int) $o['id'], $searchDate) !!}
                </div>
                <div class="flight-time-line">
                    <time 
                        data-time="{!! $f['departure']->format('H:i') !!}">{{ 
                        $flightsService->flightTime($f['departure']) }}
                    </time>
                    <span class="flight-path">— {!! $flightsService->flightIcon('plane') !!} —
                    </span>
                    <span class="flight-arrival-time">
                        @if($nextDays > 0)
                            <small class="next-day">+{!! $nextDays !!}
                            </small>
                        @endif()
                        <time 
                            data-time="{!! $f['arrival']->format('H:i') !!}">{{ 
                            $flightsService->flightTime($f['arrival']) }}
                        </time>
                    </span>
                </div>
                <small class="flight-route-code" 
                    dir="ltr">{{ $f['from'][0] }} → {!! $f['stops'] ? 
                    $siteContextService->h($f['stop_airport']) . ' → ' : '' !!}{{ $f['to'][0] }}
                </small>
            </div>
        </div>{!! "\n    " !!}
        <div class="flight-duration">
            @if($f['stops'] === 0)
                <span class="flight-direct">مباشرة
                </span>
            @else()
                <span>{!! $f['stops'] !!} توقف 
                    <small>({{ $flightsService->flightDuration($f['layover']) }})
                    </small>
                </span>
            @endif()
            <small dir="ltr">{{ $flightsService->flightDuration($f['duration']) }}
            </small>
        </div>{!! "\n    " !!}
        <div class="flight-baggage-label">{!! $flightsService->flightIcon('bag') !!}
            <span>أمتعة السفر
            </span>
        </div>{!! "\n    " !!}
        <div class="flight-card-price">
            <strong>
                <span data-flight-price>{!! min(array_column($fares, 'price')) !!}
                </span> 
                <small>ر.س
                </small>
            </strong>
            @if($left !== null && $left <= 10)
                <small 
                    class="flight-low-seats">{!! $left > 0 ? 'متبقي ' . $left . ' مقعد بهذا السعر' : 
                    'المقاعد مكتملة' !!}
                </small>
            @endif()
        </div>{!! "\n    " !!}
        <div class="flight-actions">
            <button type="button" class="flight-link" 
                data-flight-details="trip-{!! $o['id'] !!}">عرض معلومات الرحلة
            </button>
            <button type="button" class="flight-fares-toggle" aria-expanded="false" 
                aria-controls="fares-{!! $o['id'] !!}">تحقق من الأسعار 
                <span>⌄
                </span>
            </button>
        </div>{!! "\n   " !!}
    </div>{!! "\n   " !!}{!! $flightConnectionsService->flightConnectionPreview($f) !!}   
