{{-- @preserve-markup --}}
<label>سياسة الوجبات · {{ $key }}
    <input name="fares[{!! $key !!}][meal_policy]" maxlength="160" 
        value="{{ $meta['fares'][$key]['meal_policy'] ?? 'تفاصيل الوجبات غير محددة لهذه الفئة.' }}">
</label>
<label>سياسة الوجبات بالإنجليزية · {{ $key }}
    <input name="fares[{!! $key !!}][meal_policy_en]" maxlength="160" 
        value="{{ $meta['fares'][$key]['meal_policy_en'] ?? 'Meals are not specified for this fare.' }}">
</label>
