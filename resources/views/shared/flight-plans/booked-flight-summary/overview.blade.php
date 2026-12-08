{{-- @preserve-markup --}}
<div class="booked-flight-overview">
    @foreach($legs as $leg)
        <section>
            <strong>{{ ($leg['from'] ?? '') . ' → ' . ($leg['to'] ?? '') . ' · ' . ($leg['fare']['name'] ?? '') }}
            </strong>{!! $bookedFlightLegFacts($leg) !!}
        </section>
    @endforeach()
</div>
