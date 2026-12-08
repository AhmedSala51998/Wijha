{{-- @preserve-markup --}}
<option 
    value="{!! $room["id"] !!}" {!! (int) $types[$i] === (int) $room["id"] ? "selected" : "" !!}>{{ 
    $room["name"] }}
</option>
