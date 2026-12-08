{{-- @preserve-markup --}}
<label class="checkline">
    <input type="checkbox" 
        name="{!! $key !!}" {!! $edit[$key] ?? ($key === "active" ? 1 : 0) ? "checked" : "" !!}>{!! $label 
        !!}
</label>
