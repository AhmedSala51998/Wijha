{{-- @preserve-markup --}}
@isset($sections['hotel-price-breakdown'])
    @include('shared.hotel-enhancements.hotel-price-breakdown.hotel-price-breakdown')
@endisset()
@foreach($sections['label-rows1'] ?? [] as $labelSection1)
    @include('shared.hotel-enhancements.hotel-price-breakdown.span', $labelSection1)
@endforeach()
