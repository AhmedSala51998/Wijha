{{-- @preserve-markup --}}
<details class="change-proposal">
    <summary>{!! $bookingLifecycleService->text('travel.proposed_replacement_flights') !!}
    </summary>{!! $flightPlansService->bookedFlightSummary(['flight_details' => 
        json_encode($payload['snapshot'])]) !!}
</details>
