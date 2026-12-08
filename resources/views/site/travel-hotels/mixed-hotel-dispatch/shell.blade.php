{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<section class="shell section mixed-hotel-builder">
    <h1>{{ $catalog->offer($o, 'title') }} — {!! 
        $bookingLifecycleService->text('travel.different_room_types_in_one_booking') !!}
    </h1>
    <form method="get" class="box" action="/mixed-hotel">
        <input type="hidden" name="id" value="{!! $oid !!}">
