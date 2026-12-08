{{-- @preserve-markup --}}
<fieldset data-flight style="grid-column:1/-1;border:1px solid #d5dce0;border-radius:6px;padding:16px">
    <legend>فئة {{ $fare['name'] }}
    </legend>
    <div class="form-grid">
        <label>اسم الفئة
            <input name="fares[{!! $key !!}][name]" maxlength="40" value="{{ $fare['name'] }}">
        </label>
        <label>اسم الفئة بالإنجليزي
            <input name="fares[{{ $key }}][name_en]" dir="ltr" value="{{ $fare['name_en'] ?? '' }}">
        </label>
        <label>الزيادة على السعر الأساسي
            <input type="number" name="fares[{!! $key !!}][extra]" step="0.01" min="0" max="100000" 
                value="{{ $meta['fares'][$key]['extra'] ?? $fare['price'] - 
                $travelBookingService->demoFlightPrice($fareOffer, date('Y-m-d')) }}">
        </label>
