{{-- @preserve-markup --}}
<div class="box account-empty">
    <h2>{!! $bookingLifecycleService->text('travel.your_next_journey_starts_here') !!}
    </h2>
    <p>{!! $bookingLifecycleService->text('travel.no_bookings_yet_explore_available_flights_and_hotels') !!}
    </p>
    <a class="btn" href="/search">{!! $bookingLifecycleService->text('travel.start_searching') !!}
    </a>
</div>
