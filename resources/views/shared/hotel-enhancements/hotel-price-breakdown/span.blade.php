{{-- @preserve-markup --}}
<p>
    <span>{!! $label !!}{!! $key === "tax" && !empty($quote["tax_included"]) ? " (مشمولة)" : "" !!}
    </span>
    <strong>{!! $travelBookingService->money($quote[$key] ?? 0) !!}
    </strong>
</p>
