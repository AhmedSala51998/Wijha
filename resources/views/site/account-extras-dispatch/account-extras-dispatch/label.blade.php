{{-- @preserve-markup --}}
<label>{!! $bookingLifecycleService->serviceText($field[0], $field[1]) !!}
    <input name="{!! $key !!}" type="{!! $field[2] !!}" value="{{ $edit[$key] ?? "" }}" required>
</label>
