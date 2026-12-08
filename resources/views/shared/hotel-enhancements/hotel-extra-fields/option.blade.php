{{-- @preserve-markup --}}
<option 
    value="{!! $key !!}" {!! ($d[$name] ?? ($kind === "property" ? "exclusive" : (!empty($row["breakfast"]) 
    ? "breakfast" : "room_only"))) === $key ? "selected" : "" !!}>{{ 
    $bookingLifecycleService->serviceText(...$label) }}
</option>
