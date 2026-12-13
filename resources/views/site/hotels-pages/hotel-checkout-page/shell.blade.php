{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/hotels.css">
<section class="shell section hotel-checkout-page">
    <div class="hotel-checkout-heading">
        <span 
            class="eyebrow dark">{{ 
            $bookingLifecycleService->text('travel.one_last_step_to_confirm_your_stay') }}
        </span>
        <h1>{{ $bookingLifecycleService->text('travel.stay_booking_details') }}
        </h1>
        <p>{{ $bookingLifecycleService->
            text('travel.add_your_contact_details_and_guest_names_to_review_your_stay') }}
        </p>
    </div>
    <div class="checkout-grid">
        <form class="box hotel-checkout-form" method="post" 
            action="/create">{!! $adminHotelToken() !!}
            <input type="hidden" name="hotel_token" value="{{ $token }}">
            <input type="hidden" name="booking_kind" value="hotel">
            <input type="hidden" name="offer_id" value="{!! (int) $o["id"] !!}">
            <input type="hidden" name="room_id" value="{!! (int) $room["id"] !!}">
