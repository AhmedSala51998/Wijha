{{-- @preserve-markup --}}
<section class="hotel-location-panel" aria-labelledby="hotel-location-title">
    <div class="hotel-location-copy">
        <span class="eyebrow dark">{!! $bookingLifecycleService->text('travel.stay_location') !!}
        </span>
        <h2 
            id="hotel-location-title">{!! 
            $bookingLifecycleService->text('travel.find_your_way_to_the_hotel') !!}
        </h2>
        <p>{{ $address ?: $city }}
        </p>
        <div class="hotel-location-facts">
            <span>
                <i aria-hidden="true">
                </i>{!! $bookingLifecycleService->text('travel.location_and_address') !!}
            </span>{!! $hasCoordinates ? '
            <span 
                class="hotel-coordinate-badge">' . 
                $bookingLifecycleService->text('travel.pinned_on_the_map') . '
            </span>' : '' !!}
        </div>
        <a class="hotel-directions-button" href="{{ $directions }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 21s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Z"/>
                <circle cx="12" cy="9" r="2.2"/>
                <path d="M4 20h16"/>
            </svg>
            <span>{!! $bookingLifecycleService->text('travel.get_directions_to_the_hotel') !!}
            </span>
            <b aria-hidden="true">↗
            </b>
        </a>
    </div>
    <div class="hotel-location-map-card">
        <div class="hotel-location-map-heading">
            <span class="hotel-location-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="m3 15 18-12-6 18-3-7Z"/>
                    <circle cx="5.5" cy="7" r="1.2"/>
                </svg>
            </span>
            <div>
                <strong>{!! $bookingLifecycleService->text('travel.wijha_map') !!}
                </strong>
                <small>{!! $bookingLifecycleService->text('travel.explore_the_stay_location') !!}
                </small>
            </div>
            <span class="hotel-map-status">
                <i>
                </i>{!! $bookingLifecycleService->text('travel.hotel_location') !!}
            </span>
        </div>
