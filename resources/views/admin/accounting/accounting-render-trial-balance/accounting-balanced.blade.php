{{-- @preserve-markup --}}
{!! $diff < 0.01 ? '
<span class="accounting-balanced">✓ ' . $label . ' متوازن
</span>' : '
<span class="accounting-unbalanced">فرق ' . $label . ': ' . $travelBookingService->money($diff) . '
</span>' !!}
