{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input type="number" name="{!! $key !!}" step="0.01" 
        value="{{ $bookingLifecycleService->serviceSetting($key) }}" required>
</label>
