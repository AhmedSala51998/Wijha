{{-- @preserve-markup --}}
<a href="{{ $siteContextService->url('/'.str_replace('_', '-', $page)) }}"{!! $page === $active ? ' class="is-active" 
    aria-current="page"' : '' !!}>
    <span>{!! $bookingLifecycleService->serviceText(...$label) !!}
    </span>
    <span aria-hidden="true">‹
    </span>
</a>
