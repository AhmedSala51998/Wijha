{{-- @preserve-markup --}}
{!! $flightPlansService->bookedFlightSummary(['flight_details' => 
    json_encode($flightPlansService->flightSnapshot($flightBookingPlan), JSON_UNESCAPED_UNICODE)]) !!}
<p class="checkout-flight-grand-total">
    <strong>
        <span data-no-translate>{{ $isEnglish ? 'Total for all flights' : 'إجمالي جميع الرحلات' }}</span>:
        <span dir="ltr">{!! $travelBookingService->money($flightPlansService->flightPlanTotal($flightBookingPlan)) !!}</span>
    </strong>
</p>
