{{-- @preserve-markup --}}
</datalist>
</form>
</div>{!! "\n " !!}
@if(!empty($plan["change_booking"]))
    <div 
        class="shell note">{!! 
        $bookingLifecycleService->
        text('travel.selecting_replacements_for_your_existing_booking_traveler_count_and_c' . 
        'abin_are_retaine') !!}
    </div>
@endif() 
<div class="shell flight-search-grid">{!! "\n " !!}
    <aside class="flight-sidebar" aria-label="فلاتر الرحلات">{!! "\n  " !!}
        <div class="filter-title">
            <h2>الفلاتر ☷
            </h2>
            <button type="button" class="flight-link reset-action" data-reset-filters>إعادة ضبط
            </button>
        </div>{!! "\n  " !!}
        <p class="flight-result-count" aria-live="polite">عرض 
            <span data-visible-count>{!! count($offers) !!}
            </span> من إجمالي {!! count($offers) !!} الرحلات
        </p>{!! "\n  " !!}
        <details class="flight-filter" open>
            <summary>محطات التوقف
            </summary>
            <label class="flight-option">
                <input type="radio" name="stops" 
                    value="all" {!! empty($plan['direct']) ? 'checked' : '' !!}> جميع الرحلات
            </label>
            <label class="flight-option">
                <input type="radio" name="stops" 
                    value="0" {!! !empty($plan['direct']) ? 'checked' : '' !!} > مباشر
            </label>
            <label class="flight-option">
                <input type="radio" name="stops" value="1"> توقف واحد أو أقل
            </label>
            <label class="flight-option">
                <input type="radio" name="stops" value="2"> توقفان أو أقل
            </label>
            <label class="flight-option">
                <input type="radio" name="stops" value="1only"> توقف واحد فقط
            </label>
            <label class="flight-option">
                <input type="radio" name="stops" value="2only"> توقفان فقط
            </label>
        </details>{!! "\n  " !!}
        <details class="flight-filter" open>
            <summary>الأمتعة
            </summary>
            <label class="baggage-filter">
                <input type="checkbox" 
                    id="checked-baggage" {!! !empty($plan['baggage']) ? 'checked' : '' !!} > شاملة أمتعة 
                    السفر
            </label>
        </details>{!! "\n  " !!}
        <details class="flight-filter" open>
            <summary>خطوط الطيران
            </summary>
            <p 
                class="muted">{!! $en ? 'Airlines with flights in these results' : 'الشركات التي لها رحلات 
                ضمن نتائج البحث' !!}
            </p>
            <div class="airline-filters">
