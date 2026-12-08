{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
</div>
</section>{!! "\n   " !!}
<dialog class="flight-details-dialog" id="trip-{!! $o['id'] !!}">
    <div class="trip-dialog-head">
        <h2>معلومات الرحلة
        </h2>
        <button type="button" data-close-dialog aria-label="إغلاق">×
        </button>
    </div>
    <div class="trip-details-brand">{!! $flightConnectionsService->flightCarrierLogos($f) !!}
        <div>
            <strong>{{ $catalog->display($f['airline_name'] ?? '', $f['airline_name_en'] ?? null) }}
            </strong>
            <p>{{ $f['flight_number'] }} · {{ $f['cabin'] }}
            </p>
        </div>
    </div>
    @if($f['segments']){!! $flightConnectionsService->flightSegmentsHtml($f['segments']) !!}
    @else()
        <div class="flight-itinerary">
            <div>
                <strong>{{ $flightsService->flightTime($f['departure']) }}
                </strong>
                <p>{{ $f['departure']->format('Y-m-d') }}
                </p>
                <b>{{ $catalog->offer($o, 'city_from') }} ({{ $f['from'][0] }})
                </b>
                <p>{{ $f['from'][1] }}
                </p>
            </div>
            <div class="trip-duration-line">{!! $flightsService->flightIcon('plane') !!}
                <span>{{ $flightsService->flightDuration($f['duration']) }}
                </span>
                @if($f['stops'])
                    <span>توقف في {{ $f['stop_airport'] }} · {{ 
                        $flightsService->flightDuration($f['layover']) }}
                    </span>
                @endif()
            </div>
            <div>
                <strong>{{ $flightsService->flightTime($f['arrival']) }}
                </strong>
                <p>{{ $f['arrival']->format('Y-m-d') }}
                </p>
                <b>{{ $catalog->offer($o, 'city_to') }} ({{ $f['to'][0] }})
                </b>
                <p>{{ $f['to'][1] }}
                </p>
            </div>
        </div>
    @endif()
    <p>{{ $f['aircraft'] }}
    </p>
    <p class="flight-demo-notice">هذه بيانات رحلة تجريبية وليست جدول رحلات مباشرًا.
    </p>
    <button type="button" class="fare-select" data-close-dialog>تم
    </button>
</dialog>{!! "\n" !!}
