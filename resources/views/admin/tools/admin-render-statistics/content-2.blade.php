{{-- @preserve-markup --}}
<a class="{{ $statusColors[$key] }}" style="--chart-width:{!! round($count / $statusTotal * 100) !!}%;" 
    href="{{ $siteContextService->url('/admin/bookings', [ 'status' => $key]) }}" 
    title="{!! $statusLabels[$key] !!}: {!! $count !!}" 
    aria-label="{!! $statusLabels[$key] !!}: {!! $count !!}">
</a>
