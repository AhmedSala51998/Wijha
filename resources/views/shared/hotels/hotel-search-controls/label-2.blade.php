{{-- @preserve-markup --}}
<label>{{ $bookingLifecycleService->serviceText(...$label) }}
    <select name="{!! $key !!}" {!! $key === "children" ? "data-hotel-children" : "" !!}>
