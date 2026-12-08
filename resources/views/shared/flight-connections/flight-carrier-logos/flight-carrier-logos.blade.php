{{-- @preserve-markup --}}
<span 
    class="flight-carrier-logos">{!! implode("", array_map($flightsService->flightLogo(...), 
    array_values($carriers))) !!}
</span>
