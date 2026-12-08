{{-- @preserve-markup --}}
<div class="box account-empty">
    <h2>{!! $bookingLifecycleService->text('travel.start_saving_your_favorite_trips') !!}
    </h2>
    <p>{!! 
        $bookingLifecycleService->
        text('travel.use_the_heart_on_the_home_page_or_search_results_to_find_your_saved_trips_here') !!}
    </p>
    <a class="btn" href="/">{!! $bookingLifecycleService->text('travel.explore_flights') !!}
    </a>
</div>
