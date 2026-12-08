{{-- @preserve-markup --}}
@if(!$rows)
    <div class="box account-empty">
        <h2>{!! $bookingLifecycleService->text('travel.no_matching_bookings') !!}
        </h2>
        <p>{!! $bookingLifecycleService->text('travel.try_different_filters_or_start_a_new_journey') !!}
        </p>
        <a class="btn" href="/search">{!! $bookingLifecycleService->text('travel.explore_offers') !!}
        </a>
    </div>
@endif()
</div>{!! $travelBookingService->pagination('my', $current, $pages, ['q' => $bookingSearch, 'status' => 
    $bookingStatus, 'type' => $kind]) !!}{!! $accountUiService->accountShellClose() !!}
