{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input required name="{!! $pos !!}" 
        value="{{ $edit[$n] ?? ($pos === "target" ? "/search?kind=flight" : "") }}">
</label>
