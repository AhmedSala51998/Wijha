{{-- @preserve-markup --}}
<label>{{ $bookingLifecycleService->serviceText(...$label) }}
    <input type="date" name="{!! $key !!}" required min="{!! date("Y-m-d") !!}" 
        value="{{ $input[$key] ?? "" }}">
</label>
