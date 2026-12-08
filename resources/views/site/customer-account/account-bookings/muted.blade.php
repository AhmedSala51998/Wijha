{{-- @preserve-markup --}}
{!! $accountUiService->accountShellOpen($bookingLifecycleService->text('travel.my_bookings_dc3a4b'), 'my') 
    !!}
<p 
    class="muted">{!! 
    $bookingLifecycleService->
    text('travel.review_your_flights_and_stays_and_manage_your_booking_details_in_one_place') !!}
</p>
<form class="box booking-search-tools account-booking-filters" method="get" action="/my">
    <label>{!! $bookingLifecycleService->text('travel.reference_or_destination') !!}
        <input name="q" value="{{ $bookingSearch }}" 
            placeholder="{!! $bookingLifecycleService->text('travel.search_your_bookings') !!}">
    </label>
    <label>{!! $bookingLifecycleService->text('travel.booking_status') !!}
        <select name="status">
            <option value="">{!! $bookingLifecycleService->text('travel.all_bookings') !!}
            </option>
