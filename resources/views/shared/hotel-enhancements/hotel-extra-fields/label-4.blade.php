{{-- @preserve-markup --}}
<label>{!! $label !!}
    <textarea name="extra_{!! $key !!}" dir="ltr">{{ $d[$key] ?? "" }}
    </textarea>
</label>
