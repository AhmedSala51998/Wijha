{{-- @preserve-markup --}}
<label>{!! $label !!}
    <input name="{!! $field !!}" {!! in_array($field, ["code", "name"], true) ? "required " : "" !!} 
        maxlength="{!! $field === "code" ? 16 : ($field === "logo_url" ? 500 : 120) !!}" 
        type="{!! $field === "logo_url" ? "url" : "text" !!}" value="{{ $edit[$field] ?? "" }}">
</label>
