{{-- @preserve-markup --}}
<option 
    value="{{ $code }}" {!! $code === ($segment['airline'] ?? $defaults['airline']) ? 'selected' : '' 
    !!}>{{ $airline['name'] }}
</option>
