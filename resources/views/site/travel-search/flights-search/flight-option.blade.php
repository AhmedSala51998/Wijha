{{-- @preserve-markup --}}
<label class="flight-option">
    <input type="checkbox" name="airlines" value="{{ $code }}" {!! in_array($code, $selectedAirlines ?? [], true) ? 'checked' : '' !!}>{!! $flightsService->flightLogo($airline) !!}
    <span>{{ $airline['airline_name'] }}
    </span>
</label>
