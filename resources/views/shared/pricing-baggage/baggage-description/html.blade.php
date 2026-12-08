{{-- @preserve-markup --}}
@isset($sections['booked-flight-facts'])
    @include('shared.pricing-baggage.baggage-description.booked-flight-facts')
@endisset()
@foreach($sections['row-rows1'] ?? [] as $rowSection1)
    @include('shared.pricing-baggage.baggage-description.content', $rowSection1)
@endforeach()
