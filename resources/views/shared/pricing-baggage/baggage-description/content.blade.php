{{-- @preserve-markup --}}
<p>المسافر {{ $row["passenger_index"] + 1 }} · {{ $row["bags"] }} حقيبة × {{ $row["bag_weight"] }} كجم ({!! 
    $travelBookingService->money($row["bag_price"]) !!} للحقيبة) · {{ $row["kilos"] }} كجم إضافية ({!! 
    $travelBookingService->money($row["kg_price"]) !!} للكيلو) · الإجمالي {!! 
    $travelBookingService->money($row["total"]) !!}
</p>
