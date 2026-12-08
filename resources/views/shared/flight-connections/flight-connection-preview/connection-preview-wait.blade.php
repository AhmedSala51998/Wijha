{{-- @preserve-markup --}}
<div class="connection-preview-wait">{!! $flightsService->flightIcon("clock") !!}
    <strong>{{ $segment["to"][0] }}
    </strong>
    <span>{!! $en ? "Wait " : "انتظار " !!}{{ $flightsService->flightDuration((int) 
        $segment["layover_minutes"]) }}
    </span>
    <small>{!! $different ? $en ? "Change airline" : "تغيير الشركة" : ($en ? "Same airline" : "نفس الشركة") 
        !!}
    </small>
    <span>{!! $en ? "Next: " : "بعد التوقف: " !!}{{ $next["airline_name"] }}
    </span>
</div>
