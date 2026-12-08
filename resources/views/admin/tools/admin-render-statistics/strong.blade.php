{{-- @preserve-markup --}}
<a href="{{ $siteContextService->url('/admin/bookings', [ 'status' => $key]) }}">
    <i class="{{ $statusColors[$key] }}">
    </i>{{ $statusLabels[$key] }} 
    <strong>{!! $count !!}
    </strong>
</a>
