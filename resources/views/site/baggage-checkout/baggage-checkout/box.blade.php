{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<fieldset class="box">
    <legend>الرحلة {!! $n + 1 !!} · {{ $catalog->offer($o, 'title') }} · {{ $leg["date"] }}
    </legend>
    <p>الحقيبة {{ $r["bag_weight"] }} كجم: {!! $travelBookingService->money($r["bag_price"]) !!} · الكيلو 
        الإضافي: {!! $travelBookingService->money($r["kg_price"]) !!}
    </p>
    <div class="form-grid">
