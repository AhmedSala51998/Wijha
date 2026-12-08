{{-- @preserve-markup --}}
<label class="checkline">
    <input type="checkbox" name="amenity[]" 
        value="{{ $tag }}" {!! in_array($tag, (array) ($input["amenity"] ?? []), true) ? "checked" : "" 
        !!}>{{ $tag }}
</label>
