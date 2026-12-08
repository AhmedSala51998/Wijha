{{-- @preserve-markup --}}
<option 
    value="{!! $v !!}" {!! $bookingStatus === $v ? 'selected' : '' !!}>{!! 
    $bookingLifecycleService->serviceText(...$label) !!}
</option>
