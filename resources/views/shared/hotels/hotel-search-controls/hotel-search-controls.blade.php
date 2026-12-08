{{-- @preserve-markup --}}
<div class="hotel-search-controls">
    <label class="hotel-city">{{ $bookingLifecycleService->text('travel.city_or_destination') }}
        <input name="to" data-hotel-city autocomplete="off" role="combobox" aria-autocomplete="list" 
            aria-expanded="false" 
            placeholder="{{ $bookingLifecycleService->text('travel.enter_a_city_anywhere_in_the_world') }}" 
            value="{{ $to }}">
        <input type="hidden" name="city_id" value="{{ $input["city_id"] ?? "" }}">
        <div class="hotel-city-options" hidden role="listbox">
        </div>
    </label>
