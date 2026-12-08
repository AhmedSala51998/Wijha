{{-- @preserve-markup --}}
<p>{{ $r["title"] }} · {!! $bookingLifecycleService->text('travel.segment_a06b3f') !!} {!! 
    $r["segment_index"] + 1 !!} · {!! $bookingLifecycleService->text('travel.passenger') !!} {!! 
    $r["passenger_index"] + 1 !!} · 
    <strong>{{ $r["seat_code"] }}
    </strong>
</p>
