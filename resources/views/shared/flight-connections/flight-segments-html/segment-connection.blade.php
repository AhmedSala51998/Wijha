{{-- @preserve-markup --}}
<div class="segment-connection">{!! $flightsService->flightIcon("clock") !!}
    <span>{!! $en ? "Connection at " : "توقف في " !!}{{ $segment["to"][1] }} ({{ $segment["to"][0] }}) · 
        {!! $en ? "Waiting time: " : "مدة الانتظار: " !!}{{ $flightsService->flightDuration((int) 
        $segment["layover_minutes"]) }}
