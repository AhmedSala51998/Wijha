{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
  
<article class="home-flight-card" data-home-flight="{!! $o['id'] !!}" 
    data-direct="{!! $f['stops'] === 0 ? '1' : '0' !!}">{!! "\n   " !!}
    <div class="home-flight-cover">
        <img src="{{ $o['image_url'] }}" alt="{{ $catalog->offer($o, 'city_to') }}" loading="lazy">
        <span 
            class="home-flight-tag">{!! $f['stops'] === 0 ? $en ? 'Direct' : 'رحلة مباشرة' : ($en ? 
            'Connecting' : 'مع توقف') !!}
        </span>
        <button type="button" class="save-route" data-save-route="{!! $o['id'] !!}" 
            aria-label="حفظ {{ $catalog->offer($o, 'title') }} في المفضلة" aria-pressed="false">♡
        </button>
    </div>{!! "\n   " !!}
    <div class="home-flight-body">
        <div class="home-flight-airline">{!! $flightConnectionsService->flightCarrierLogos($f) !!}
            <span>{{ $catalog->display($f['airline_name'] ?? '', $f['airline_name_en'] ?? null) }}
            </span>
            <small>{{ $flightsService->flightDuration($f['duration']) }}
            </small>
        </div>{!! "\n    " !!}
        <h3>
            <span>{{ $catalog->offer($o, 'city_from') }}
            </span>
            <span class="home-route-arrow" aria-hidden="true">←
            </span>
            <span>{{ $catalog->offer($o, 'city_to') }}
            </span>
        </h3>{!! "\n    " !!}
        <div class="home-flight-facts">
            <span 
                dir="ltr">{{ $f['from'][0] . ' → ' . ($f['stops'] ? $f['stop_airport'] . ' → ' : '') . 
                $f['to'][0] }}
            </span>
            <span>{!! $en ? 'Compare baggage & fares' : 'قارن الأمتعة وفئات التذاكر' !!}
            </span>
        </div>{!! "\n    " !!}
        <div class="home-flight-bottom">
            <div>
                <small>{!! $en ? 'From / adult' : 'ابتداءً من / بالغ' !!}
                </small>
                <strong>{!! $travelBookingService->money($flightPlansService->flightLowestPrice($o, 
                    date('Y-m-d'))) !!}
                </strong>
            </div>
            <a class="home-route-action" 
                href="{{ $siteContextService->url('/search', [
                    'kind' => 'flight',
                    'from' => $f['from'][0],
                    'to' => $f['to'][0],
                    'airlines' => implode(',', $f['airline_codes']),
                    'date' => date('Y-m-d'),
                    'focus' => $o['id'],
                ]) }}">{!! $en ? 'View flight' : 'شوف الرحلة' !!} ↗
            </a>
        </div>{!! "\n   " !!}
    </div>{!! "\n  " !!}
</article>{!! "\n " !!}
