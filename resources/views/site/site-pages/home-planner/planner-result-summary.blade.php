{{-- @preserve-markup --}}
</select>
</label>
<label>{!! $plannerEn ? 'Maximum fare per adult (SAR)' : 'أقصى سعر للبالغ (ر.س)' !!}
    <input type="number" name="budget" min="0" step="any" inputmode="decimal" 
        placeholder="{!! $plannerEn ? 'Any budget' : 'بدون حد للميزانية' !!}">
</label>
<button type="submit">{!! $plannerEn ? 'Find my trip' : 'شوف رحلتي' !!} 
    <span aria-hidden="true">↗
    </span>
</button>
</form>{!! "\n " !!}
<p class="planner-result-summary" role="status" aria-live="polite" data-planner-summary 
    data-template="{!! $plannerEn ? '{count} routes match your choices' : '{count} رحلات تناسب اختياراتك' 
    !!}">{!! $plannerEn ? 'Fares shown for today; verify your travel date and fare details.' : 'الأسعار 
    المعروضة لليوم؛ راجع تاريخ سفرك وتفاصيل التذكرة قبل الحجز.' !!}
</p>{!! "\n " !!}
<div class="planner-route-grid">
