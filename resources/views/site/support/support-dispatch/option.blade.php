{{-- @preserve-markup --}}
<option 
    value="{!! $b['id'] !!}"{!! $siteContextService->queryId('bookings', 'booking') === (int) $b['id'] ? ' selected' : '' 
    !!}>{{ $b['reference_code'] }}
</option>
