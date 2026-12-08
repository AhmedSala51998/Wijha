{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input 
        name="{!! $key !!}" {!! str_contains($key, "time") ? 'type="time"' : ($key === "stars" ? 
        'type="number" min="0" max="5"' : "") !!} value="{{ $p[$key] ?? "" }}">
</label>
