{{-- @preserve-markup --}}
<label>{{ $label }}
    <input type="number" name="{!! $key !!}" min="0" max="10" step="0.001" required 
        value="{{ $rules[$key] }}">
</label>
