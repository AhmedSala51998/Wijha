{{-- @preserve-markup --}}
<option 
    value="{!! $n !!}" {!! $n === $searchGuests ? 'selected' : '' !!}>{!! $n !!} {!! 
    $bookingLifecycleService->serviceText($n === 1 ? 'ضيف' : 'ضيوف', $n === 1 ? 'guest' : 'guests') !!}
</option>
