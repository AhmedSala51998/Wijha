{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/flights.css?v=9">
<form class="box change-route-form" method="get" action="/search">
    <input type="hidden" name="kind" value="flight">
    <input type="hidden" name="change_booking" value="{!! $id !!}">{!! $controls !!}
</form>
<script src="/assets/flight-search-controls.js" defer>
</script>
