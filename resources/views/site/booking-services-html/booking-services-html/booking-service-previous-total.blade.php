{{-- @preserve-markup --}}
<p 
    class="booking-service-previous-total">{!! 
    $bookingLifecycleService->text('travel.booking_total_before_change') !!}{!! 
    $travelBookingService->money($payload["previous_total"] ?? $b["total"]) !!}
</p>
