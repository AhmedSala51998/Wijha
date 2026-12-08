{{-- @preserve-markup --}}
@isset($sections['hotel-nightly'])
    @include('shared.hotel-enhancements.hotel-nightly-details.hotel-nightly')
@endisset()
@foreach($sections['night-rows1'] ?? [] as $nightSection1)
    @include('shared.hotel-enhancements.hotel-nightly-details.content', $nightSection1)
@endforeach()
