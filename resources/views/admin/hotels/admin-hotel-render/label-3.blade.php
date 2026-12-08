{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input required name="{!! $key !!}" {!! $key === "name" ? 'maxlength="120"' : 'type="number" min="0" 
        step="' . ($key === "price" ? "0.01" : "1") . '"' !!} value="{{ $edit[$key] ?? $value }}">
</label>
