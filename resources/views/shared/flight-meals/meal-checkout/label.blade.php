{{-- @preserve-markup --}}
<label>{!! $bookingLifecycleService->text('travel.traveler') !!}{!! $p + 1 !!}
    <select name="flight_meals[{!! $n !!}][{!! $segment !!}][{!! $p !!}]">
        <option value="">{!! $bookingLifecycleService->text('travel.no_extra_meal') !!}
        </option>
