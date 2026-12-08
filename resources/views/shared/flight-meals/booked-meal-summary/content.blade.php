{{-- @preserve-markup --}}
<p>{!! $bookingLifecycleService->text('travel.traveler') !!}{!! $r['passenger_index'] + 1 !!} · {!! 
    $bookingLifecycleService->text('travel.segment') !!}{!! $r['segment_index'] + 1 !!} · {{ $name }} · {!! 
    $travelBookingService->money($r['price']) !!}
</p>
