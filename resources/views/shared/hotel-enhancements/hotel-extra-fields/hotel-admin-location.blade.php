{{-- @preserve-markup --}}
<section class="hotel-admin-location" data-hotel-location-picker 
    aria-labelledby="hotel-admin-location-title">
    <div class="hotel-admin-location-head">
        <span class="hotel-location-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" style="display:block;width:23px;height:23px;fill:#17384b">
                <path d="m3 15 18-12-6 18-3-7Z"/>
                <circle cx="5.5" cy="7" r="1.2"/>
            </svg>
        </span>
        <div>
            <h3 
                id="hotel-admin-location-title">{!! 
                $bookingLifecycleService->text('travel.pin_the_hotel_on_the_map') !!}
            </h3>
            <p>{!! 
                $bookingLifecycleService->
                text('travel.search_for_a_place_or_paste_a_google_maps_link_then_choose_a_result_o' . 
                'r_click_the_map') !!}
            </p>
        </div>
    </div>
    <div class="hotel-admin-map-search">
        <div class="hotel-admin-map-search-field">
            <input type="text" autocomplete="off" enterkeyhint="search" data-hotel-map-search-input 
                placeholder="{{ 
                $bookingLifecycleService->text('travel.hotel_name_address_or_google_maps_link') }}" 
                aria-label="{{ $bookingLifecycleService->text('travel.search_hotel_location') }}">
            <span class="hotel-admin-map-search-spinner" data-hotel-map-search-spinner 
                aria-hidden="true" hidden>
                <i>
                </i>
                <i>
                </i>
                <i>
                </i>
            </span>
        </div>
        <div class="hotel-admin-map-results" data-hotel-map-results role="listbox" 
            aria-label="{{ $bookingLifecycleService->text('travel.location_search_results') }}" hidden>
        </div>
    </div>
    <p class="hotel-admin-map-status" data-hotel-map-status role="status" aria-live="polite">
    </p>
    <div class="hotel-admin-map-canvas" data-hotel-map-canvas role="application" 
        aria-label="{{ $bookingLifecycleService->text('travel.hotel_location_map') }}">
    </div>
    <small class="hotel-admin-map-attribution">© OpenStreetMap
    </small>
</section>
