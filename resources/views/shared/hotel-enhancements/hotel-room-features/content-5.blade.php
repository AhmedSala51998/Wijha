{{-- @preserve-markup --}}
<p>رسوم الطفل لكل ليلة: {!! $travelBookingService->money((float) $d['child_fee']) !!} · من عمر {{ 
    $d['child_fee_age'] ?? 0 }} سنة
</p>
