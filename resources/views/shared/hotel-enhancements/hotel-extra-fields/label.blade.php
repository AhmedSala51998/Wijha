{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input name="extra_{!! $key !!}" type="{!! $type !!}" {!! $type === "number" ? 'min="0" 
        step="0.01" ' : "" !!}value="{{ $d[$key] ?? $default }}">
</label>
