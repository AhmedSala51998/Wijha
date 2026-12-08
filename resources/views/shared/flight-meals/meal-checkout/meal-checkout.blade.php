{{-- @preserve-markup --}}
<section class="meal-checkout">
    <h2>{!! $bookingLifecycleService->text('travel.onboard_meals') !!}
    </h2>
    <p 
        class="muted">{!! 
        $bookingLifecycleService->
        text('travel.optional_selection_per_traveler_and_segment_each_selection_is_charged_once') !!}
    </p>
