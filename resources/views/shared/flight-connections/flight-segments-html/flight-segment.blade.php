{{-- @preserve-markup --}}
<section class="flight-segment">
    <div class="segment-carrier">{!! $flightsService->flightLogo($segment) !!}
        <div>
            <strong>{{ $segment["airline_name"] }}
            </strong>
            <small>{{ $segment["flight_number"] }} · {{ $flightsService->flightDuration((int) 
                $segment["duration_minutes"]) }}
            </small>
        </div>
    </div>
    <div class="segment-route">
        <div>
            <strong>{{ $segment["from"][0] }}
            </strong>
            <span>{{ $segment["from"][1] }}
            </span>
            <time>{{ $departure->format("Y-m-d H:i") }}
            </time>
        </div>
        <span aria-hidden="true">→
        </span>
        <div>
            <strong>{{ $segment["to"][0] }}
            </strong>
            <span>{{ $segment["to"][1] }}
            </span>
            <time>{{ $arrival->format("Y-m-d H:i") }}
            </time>
        </div>
    </div>
</section>
