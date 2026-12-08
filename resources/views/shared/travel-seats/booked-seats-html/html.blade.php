{{-- @preserve-markup --}}
@isset($sections['box'])
    @include('shared.travel-seats.booked-seats-html.box', $sections['box'])
@endisset()
@foreach($sections['r-rows1'] ?? [] as $rSection1)
    @include('shared.travel-seats.booked-seats-html.strong', $rSection1)
@endforeach()
