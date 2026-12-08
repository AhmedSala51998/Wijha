{{-- @preserve-markup --}}
<div class="box account-stat">
    <strong>{!! (int) $stats[$key] !!}
    </strong>
    <span>{!! $bookingLifecycleService->serviceText(...$label) !!}
    </span>
</div>
