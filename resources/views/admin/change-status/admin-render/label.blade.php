{{-- @preserve-markup --}}
<label>{{ $label }}
    <textarea name="{{ $key }}" maxlength="500">{{ $content[$key] ?? "" }}
    </textarea>
</label>
