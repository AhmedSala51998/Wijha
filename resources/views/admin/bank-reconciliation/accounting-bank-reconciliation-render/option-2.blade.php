{{-- @preserve-markup --}}
<option 
    value="{!! (int) $c['id'] !!}"{!! (float) $c['signed_amount'] * (float) $line['signed_amount'] < 0 ? ' 
    disabled' : '' !!}>#{!! (int) $c['id'] !!} · {{ $c['entry_date'] . ' ' . $c['description'] }} · {!! 
    $travelBookingService->money($c['signed_amount']) !!}
</option>
