{{-- @preserve-markup --}}
@if($error)
    <div class="error">{{ $error }}
    </div>
@endif()
<h2>{{ $bookingLifecycleService->text('travel.contact_details') }}
</h2>
<p 
    class="hotel-checkout-section-note">{{ 
    $bookingLifecycleService->text('travel.we_will_use_these_details_to_send_your_booking_information') }}
</p>
<div class="hotel-booking-fields">
