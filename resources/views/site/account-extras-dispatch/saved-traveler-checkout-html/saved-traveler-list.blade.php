{{-- @preserve-markup --}}
<script type="application/json" 
    id="saved-traveler-list">{!! json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | 
    JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}
</script>
<script src="/assets/saved-travelers.js" defer>
</script>
