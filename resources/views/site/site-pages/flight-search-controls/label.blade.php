{{-- @preserve-markup --}}
<label>
    <input type="radio" name="cabin" 
        value="{!! $key !!}" {!! $travelers['cabin'] === $key ? 'checked' : '' !!}> {!! $c['name'] !!}
</label>
