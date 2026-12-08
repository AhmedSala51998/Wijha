{{-- @preserve-markup --}}
@isset($sections['hotel-review-summary'])
    {!! $sections['hotel-review-summary']['value'] !!}
@endisset()
@foreach($sections['review-rows1'] ?? [] as $reviewSection1)
    @include('site.travel-hotels.hotel-reviews-html.box', $reviewSection1)
@endforeach()
