{{-- @preserve-markup --}}
<div class="hotel-search-controls" style="display:block">
    <label class="hotel-city">{{ $english ? 'Hotel city' : 'مدينة الفندق' }}
        <input name="to" data-hotel-city autocomplete="off" role="combobox" aria-autocomplete="list" 
            aria-expanded="false" value="{{ $selectedCity }}">
        <input type="hidden" name="city_id" value="{{ $p["city_id"] ?? "" }}">
        <div class="hotel-city-options" hidden role="listbox">
        </div>
    </label>
</div>
