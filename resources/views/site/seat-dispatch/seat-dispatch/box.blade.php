{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<article class="box" data-seat-stage>
    <h2>{{ $catalog->offer($leg, 'title', false) }} · {!! $bookingLifecycleService->text('travel.segment_f795b3') !!} {!! $s + 1 !!}
    </h2>
    <div class="seat-layout" dir="ltr">
