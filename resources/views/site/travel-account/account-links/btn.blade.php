{{-- @preserve-markup --}}
<a class="btn secondary" href="/{!! str_replace('_', '-', $key) !!}">{!! $bookingLifecycleService->serviceText(...$label) !!}
</a>
