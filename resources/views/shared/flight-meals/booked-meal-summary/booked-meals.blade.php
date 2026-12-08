{{-- @preserve-markup --}}
<div class="booked-meals">
    <p>
        <strong>{!! $bookingLifecycleService->text('travel.meals') !!}
        </strong>{{ $flightMealPolicy($leg['fare'] ?? []) }}
    </p>
