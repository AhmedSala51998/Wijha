{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input type="number" min="0" max="100" name="fares[{!! $key !!}][{!! $field !!}]" 
        value="{{ $fare[$field] }}">
</label>
