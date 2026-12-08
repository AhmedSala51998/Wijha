{{-- @preserve-markup --}}
@isset($sections['booked-meals'])
    @include('shared.flight-meals.booked-meal-summary.booked-meals', $sections['booked-meals'])
@endisset()
@foreach($sections['r-rows1'] ?? [] as $rSection1)
    @include('shared.flight-meals.booked-meal-summary.content', $rSection1)
@endforeach()
