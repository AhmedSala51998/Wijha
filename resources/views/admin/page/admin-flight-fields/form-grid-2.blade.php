{{-- @preserve-markup --}}
<fieldset data-flight style="grid-column:1/-1;border:1px solid #d5dce0;border-radius:6px;padding:16px">
    <legend>مطار {!! $label !!}
    </legend>
    <div class="form-grid">
        <label>رمز المطار IATA
            <input name="{!! $side !!}_airport_code" maxlength="3" pattern="[A-Za-z]{3}" 
                value="{{ $airport[0] === '—' ? '' : $airport[0] }}">
        </label>
        <label>اسم المطار
            <input name="{!! $side !!}_airport_name" maxlength="120" value="{{ $airport[1] }}">
        </label>
        <label>اسم صالة {!! $label !!} (اختياري)
            <input name="{{ $side }}_terminal_name" maxlength="120"
                value="{{ $meta[$side.'_terminal_name'] ?? '' }}" placeholder="مثال: الصالة الدولية">
        </label>
        <label>رقم صالة {!! $label !!} (اختياري)
            <input name="{{ $side }}_terminal_number" maxlength="30"
                value="{{ $meta[$side.'_terminal_number'] ?? '' }}" placeholder="مثال: 1">
        </label>
        <label>المنطقة الزمنية
            <select name="{!! $side !!}_airport_zone" data-timezone-lazy
                data-timezone-current="{{ $airport[2] }}">
                <option value="{{ $airport[2] }}" selected>{{ $airport[2] }}</option>
