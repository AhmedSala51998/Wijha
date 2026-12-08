{{-- @preserve-markup --}}
<div class="hotel-location-map-fallback" role="img" 
    aria-label="{{ $bookingLifecycleService->text('travel.illustrative_hotel_location_preview') }}">
    <svg viewBox="0 0 720 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <path class="map-river" d="M-40 229C90 155 131 289 247 217s141-80 219-29 132 49 294-24"/>
        <path class="map-road" 
            d="M-20 53 180 130l130-152M82 330l118-132 165 18 140-127M315 324l44-105 110-28 113 
            99M483-30l-54 118 86 93 220 8M-10 154l161-34 100 50 53 113"/>
        <path class="map-road map-road-secondary" 
            d="m27 263 102-64 51-69 80-23m121-73 43 77 91-48 128 8m-85 207 91-80 80-30"/>
        <circle class="map-block" cx="119" cy="91" r="19"/>
        <circle class="map-block" cx="282" cy="74" r="14"/>
        <circle class="map-block" cx="553" cy="90" r="22"/>
        <circle class="map-block" cx="241" cy="259" r="20"/>
        <circle class="map-block" cx="612" cy="237" r="17"/>
        <g class="map-pin" transform="translate(360 133)">
            <circle r="36"/>
            <path d="M0 29s-18-17-18-31a18 18 0 1 1 36 0C18 12 0 29 0 29Z"/>
            <circle cy="-2" r="5"/>
        </g>
    </svg>
    <span 
        class="hotel-location-preview-label">{{ $city ?: 
        $bookingLifecycleService->text('travel.hotel_location') }}
    </span>
    <span 
        class="hotel-location-approx">{!! 
        $bookingLifecycleService->text('travel.add_hotel_coordinates_to_show_the_exact_location') !!}
    </span>
</div>
