{{-- @preserve-markup --}}
<option 
    value="{!! $code !!}" {!! ($meta['airline'] ?? $defaults['airline']) === $code ? 'selected' : '' !!}>{{ 
    $airline['name'] }}
</option>
