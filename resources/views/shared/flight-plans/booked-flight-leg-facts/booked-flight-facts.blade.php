{{-- @preserve-markup --}}
<div class="booked-flight-facts">
    <p>
        <strong>{{ $isEnglish ? 'Route type:' : 'نوع الرحلة:' }}
        </strong> {{ $route }}
    </p>
    <p>
        <strong>{{ $isEnglish ? 'Baggage per traveler:' : 'الأمتعة لكل مسافر:' }}
        </strong> {{ $cabin }} · {{ $checked }}
    </p>{!! $pricingBaggageService->baggageDescription($leg['extra_baggage'] ?? []) !!}{!! 
        $flightMealsService->bookedMealSummary($leg) !!}{!! 
        $flightConnectionsService->flightSegmentsHtml($leg['segments'] ?? []) !!}
</div>
