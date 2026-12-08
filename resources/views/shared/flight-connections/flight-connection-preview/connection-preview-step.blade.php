{{-- @preserve-markup --}}
<section class="connection-preview-step">
    <div class="connection-preview-airports">
        <strong>{{ $segment["from"][0] }}
        </strong>
        <span aria-hidden="true">→
        </span>
        <strong>{{ $segment["to"][0] }}
        </strong>
    </div>
    <small>{{ $segment["from"][1] }} → {{ $segment["to"][1] }}
    </small>
    <div class="connection-preview-carrier">{!! $flightsService->flightLogo($segment) !!}
        <span>{{ $segment["airline_name"] }}
            <small>{{ $segment["flight_number"] }}
            </small>
        </span>
    </div>
    <small>{{ (new \DateTimeImmutable($segment["departure"]))->format("H:i") }} → {{ (new 
        \DateTimeImmutable($segment["arrival"]))->format("H:i") }}
    </small>
</section>
