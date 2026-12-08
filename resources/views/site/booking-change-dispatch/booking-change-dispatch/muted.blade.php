{{-- @preserve-markup --}}
{!! $accountUiService->accountShellOpen($title, 'my') !!}
<p 
    class="muted">{!! 
    $bookingLifecycleService->
    text('travel.the_same_travelers_and_cabin_are_retained_choose_a_new_route_airline_' . 
    'and_fare_previou') !!}
</p>
