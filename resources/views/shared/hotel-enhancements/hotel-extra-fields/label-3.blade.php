{{-- @preserve-markup --}}
<label>{!! $label !!}
    <textarea name="extra_{!! $key !!}">{{ $d[$key] ?? "" }}
    </textarea>
</label>
