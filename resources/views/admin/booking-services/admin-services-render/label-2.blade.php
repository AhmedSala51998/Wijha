{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input name="{!! $key !!}" type="number" min="0" step="0.01" 
        value="{!! $key === "per_user_limit" ? 1 : 0 !!}" required>
</label>
