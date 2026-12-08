{{-- @preserve-markup --}}
@if(!$offers)
    <div 
        class="empty">{!! 
        $bookingLifecycleService->text('travel.no_results_found_try_changing_your_search_options') !!}
    </div>
@endif()
</div>{!! $travelBookingService->pagination('search', $resultPage, $resultPages, ['kind' => $kind, 'from' 
    => $from, 'to' => $to, 'date' => $searchDate, 'end' => $searchEnd, 'guests' => $searchGuests, 'start' 
    => (string) ($input->query('start') ?? '')]) !!}
</section>
