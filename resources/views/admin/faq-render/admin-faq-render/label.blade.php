{{-- @preserve-markup --}}
<label>{!! $label !!}
    <textarea required name="{!! $field !!}" 
        maxlength="{!! str_starts_with($field, "question") ? 300 : 2000 !!}">{{ $edit[$pos] ?? "" }}
    </textarea>
</label>
