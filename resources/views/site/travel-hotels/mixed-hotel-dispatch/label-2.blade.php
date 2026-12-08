{{-- @preserve-markup --}}
<label>{!! $bookingLifecycleService->serviceText($label[0], $label[1]) !!}
    <input name="{!! $key !!}" value="{{ $label[2] }}" required>
</label>
