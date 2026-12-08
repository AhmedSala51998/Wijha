{{-- @preserve-markup --}}
<details class="box hotel-results-map">
    <summary>{!! $bookingLifecycleService->text('travel.show_hotels_and_prices_on_map') !!}
    </summary>
    <div id="hotel-results-map" class="hotel-map-frame">
    </div>
    <script type="application/json" 
        id="hotel-map-data">{!! json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | 
        JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}
    </script>
    <link rel="stylesheet" href="/assets/leaflet/leaflet.css">
    <script src="/assets/leaflet/leaflet.js" defer>
    </script>
    <script src="/assets/hotel-map.js" defer>
    </script>
</details>
