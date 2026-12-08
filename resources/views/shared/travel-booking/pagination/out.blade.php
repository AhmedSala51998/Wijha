{{-- @preserve-markup --}}
@isset($sections['pagination'])
    @include('shared.travel-booking.pagination.pagination', $sections['pagination'])
@endisset()
@foreach($sections['number-rows1'] ?? [] as $numberSection1)
    @include('shared.travel-booking.pagination.content', $numberSection1)
@endforeach()
