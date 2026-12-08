{{-- @preserve-markup --}}
<label>{!! $label !!}
    <textarea name="{!! $key !!}">{{ $p[$key] ?? "" }}
    </textarea>
</label>
