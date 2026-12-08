{{-- @preserve-markup --}}
</select>
</label>{!! "\n" !!}
<label data-flight>رابط شعار شركة الطيران (اختياري HTTPS)
    <input name="airline_logo" type="url" value="{{ $meta['logo_url'] ?? '' }}">
</label>
<label data-flight>رقم الرحلة
    <input name="flight_number" maxlength="20" 
        value="{{ $meta['flight_number'] ?? $defaults['flight_number'] }}">
</label>{!! "\n" !!}
<label data-flight>موعد المغادرة (توقيت مدينة المغادرة)
    <input name="departure" type="time" 
        value="{{ $meta['departure'] ?? $defaults['departure']->format('H:i') }}">
</label>{!! "\n" !!}
<label data-flight>نظام مواعيد الرحلة
    <select name="schedule_type" id="flight-schedule-type" data-flight-schedule-type>
        <option value="single" @selected(($scheduleType ?? 'single') === 'single')>رحلة في يوم محدد</option>
        <option value="recurring" @selected(($scheduleType ?? 'single') === 'recurring')>رحلة متكررة</option>
    </select>
</label>{!! "\n" !!}
<label data-flight data-flight-schedule-panel="single" @if(($scheduleType ?? 'single') !== 'single') hidden @endif>تاريخ الرحلة
    <input name="schedule_date" type="date" min="{{ date('Y-m-d') }}"
        value="{{ $schedule['date'] ?? '' }}" @if(($scheduleType ?? 'single') === 'single') required @endif>
</label>{!! "\n" !!}
<div data-flight data-flight-schedule-panel="recurring" @if(($scheduleType ?? 'single') !== 'recurring') hidden @endif
    style="grid-column:1/-1">
    <div class="form-grid">
        <label>تبدأ من
            <input name="schedule_start_date" type="date" min="{{ date('Y-m-d') }}"
                value="{{ $schedule['start_date'] ?? '' }}" @if(($scheduleType ?? 'single') !== 'recurring') disabled @else required @endif>
        </label>
        <label>حتى
            <input name="schedule_end_date" type="date" min="{{ date('Y-m-d') }}"
                value="{{ $schedule['end_date'] ?? '' }}" @if(($scheduleType ?? 'single') !== 'recurring') disabled @else required @endif>
        </label>
        <fieldset class="flight-schedule-weekdays" style="grid-column:1/-1">
            <legend>أيام تشغيل الرحلة</legend>
            <div class="form-grid">
                @foreach ([1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة', 6 => 'السبت', 7 => 'الأحد'] as $weekday => $weekdayName)
                    <label style="display:flex;align-items:center;gap:8px">
                        <input type="checkbox" name="schedule_weekdays[]" value="{{ $weekday }}"
                            @checked(in_array($weekday, $scheduleWeekdays ?? [1, 2, 3, 4, 5, 6, 7], true))
                            @if(($scheduleType ?? 'single') !== 'recurring') disabled @endif>
                        {{ $weekdayName }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    </div>
</div>{!! "\n" !!}
<label data-flight>مدة الطيران بالدقائق (بدون الانتظار)
    <input name="duration_minutes" type="number" min="15" max="1800" 
        value="{{ $meta['duration_minutes'] ?? 130 }}">
</label>{!! "\n" !!}
<label data-flight>عدد التوقفات
    <input name="stops" type="number" min="0" max="2" value="{{ $meta['stops'] ?? $defaults['stops'] }}">
</label>{!! "\n" !!}
<label data-flight>مدة الانتظار بالدقائق
    <input name="layover_minutes" type="number" min="0" max="2880" 
        value="{{ $meta['layover_minutes'] ?? $defaults['layover'] }}">
</label>{!! "\n" !!}
<label data-flight>رمز مطار التوقف
    <input name="stop_airport" maxlength="3" pattern="[A-Za-z]{3}" 
        value="{{ $meta['stop_airport'] ?? 'RUH' }}">
</label>{!! "\n" !!}
