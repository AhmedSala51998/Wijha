{{-- @preserve-markup --}}
<form method="post" class="accounting-commission-rule" action="{{ route('admin.action.accounting_commission_rule', request()->query()) }}">
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <input type="hidden" name="action" value="accounting_commission_rule">
    <input type="hidden" name="service_kind" value="{!! $kind !!}">
    <input type="hidden" name="supplier_name" value="">
    <h3>النسبة الافتراضية · {!! $label !!}
    </h3>
    <label>عمولة وجهة %
        <input type="number" name="commission_percent" min="0.01" max="99.99" step="0.01" 
            value="{{ $rule['commission_percent'] ?? '' }}" required>
    </label>
    <label class="checkbox-label">
        <input type="checkbox" 
            name="active" {!! $rule && $rule['active'] ? 'checked' : '' !!}> تفعيل النسبة الافتراضية
    </label>
    <button class="btn">حفظ
    </button>
</form>
