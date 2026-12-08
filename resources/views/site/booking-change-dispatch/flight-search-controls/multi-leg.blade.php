{{-- @preserve-markup --}}
<div class="multi-leg">
    <input name="leg_from[]" value="{{ $city }}" placeholder="من" required>
    <input name="leg_to[]" value="{{ $controlInput['leg_to'][$n] ?? '' }}" placeholder="إلى" required>
    <input name="leg_date[]" type="date" value="{{ $controlInput['leg_date'][$n] ?? '' }}" 
        min="{!! date('Y-m-d') !!}" required>
    <button type="button" data-remove-leg aria-label="حذف الرحلة">×
    </button>
</div>
