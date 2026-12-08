{{-- @preserve-markup --}}
@include('shared.hotels.booked-hotel-summary.html', ['sections' => $bodySections])
<strong>إجمالي الإقامة: {!! $travelBookingService->money($hotel["quote"]["total"]) !!}
</strong>
<p>{{ $hotel["property"]["policies"] ?? "" }}
</p>
</article>
