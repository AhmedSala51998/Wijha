{{-- @preserve-markup --}}
<option 
    value="{!! $key !!}" {!! ($input["meal_plan"] ?? "") === $key ? "selected" : "" !!}>{{ 
    $bookingLifecycleService->serviceText(...$label) }}
</option>
