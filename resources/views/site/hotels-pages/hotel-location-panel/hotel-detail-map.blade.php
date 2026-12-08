{{-- @preserve-markup --}}
<div id="hotel-detail-map" class="hotel-detail-map" role="application" 
    aria-label="{{ $bookingLifecycleService->text('travel.interactive_map_showing_the_hotel_location') }}">
</div>
<script type="application/json" id="hotel-detail-map-data">{!! $data !!}
</script>
<link rel="stylesheet" href="/assets/leaflet/leaflet.css">
<script src="/assets/leaflet/leaflet.js" defer>
</script>
<script src="/assets/hotel-detail-map.js?v=1" defer>
</script>
