{{-- @preserve-markup --}}
<button class="btn secondary">{!! $bookingLifecycleService->text('travel.update_quote') !!}
</button>
</form>
<h2>{!! $bookingLifecycleService->text('travel.all_rooms_total') !!}: {!! 
    $travelBookingService->money($quote["total"]) !!}
</h2>
