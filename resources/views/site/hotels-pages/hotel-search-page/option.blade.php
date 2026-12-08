{{-- @preserve-markup --}}
<option 
    value="{!! $n !!}" {!! $n === $stars ? "selected" : "" !!}>{!! $n !!} {{ 
    $bookingLifecycleService->text('travel.stars') }}
</option>
