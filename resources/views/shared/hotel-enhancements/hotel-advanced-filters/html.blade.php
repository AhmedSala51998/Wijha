{{-- @preserve-markup --}}
@isset($sections['label'])
    @include('shared.hotel-enhancements.hotel-advanced-filters.label', $sections['label'])
@endisset()
@foreach($sections['label-rows1'] ?? [] as $labelSection1)
    @include('shared.hotel-enhancements.hotel-advanced-filters.option', $labelSection1)
@endforeach()
