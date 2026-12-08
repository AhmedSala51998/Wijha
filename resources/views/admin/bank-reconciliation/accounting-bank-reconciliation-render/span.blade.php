{{-- @preserve-markup --}}
<span>#{!! (int) $m['accounting_line_id'] !!} · {{ $m['entry_date'] . ' ' . $m['description'] }} · {!! 
    $travelBookingService->money($m['signed_amount']) !!}
</span>
