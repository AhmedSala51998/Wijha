{{-- @preserve-markup --}}
<tr class="accounting-commission-rule-row">
    <td>
        <select aria-label="تعديل نوع الخدمة" name="service_kind" form="{{ 'commission-rule-'.$rule['id'] }}">
            <option value="flight" @selected($rule['service_kind'] === 'flight')>طيران</option>
            <option value="hotel" @selected($rule['service_kind'] === 'hotel')>فنادق</option>
        </select>
    </td>
    <td>
        <input aria-label="تعديل اسم المورد" name="supplier_name" form="{{ 'commission-rule-'.$rule['id'] }}" maxlength="190"
            value="{{ $rule['supplier_name'] ?? '' }}"
            placeholder="{{ $rule['supplier_name'] === null ? 'افتراضية' : 'اسم المورد' }}">
    </td>
    <td>
        <input aria-label="تعديل نسبة العمولة" type="number" name="commission_percent" form="{{ 'commission-rule-'.$rule['id'] }}"
            min="0.01" max="99.99" step="0.01" required value="{{ $rule['commission_percent'] }}">
    </td>
    <td>
        <label class="checkbox-label">
            <input type="checkbox" name="active" value="1" form="{{ 'commission-rule-'.$rule['id'] }}"
                {!! $rule['active'] ? 'checked' : '' !!}> مفعلة
        </label>
    </td>
    <td>
        <form id="{{ 'commission-rule-'.$rule['id'] }}" method="post" class="accounting-inline-form"
            action="{{ route('admin.action.accounting_commission_rule', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="accounting_commission_rule">
            <input type="hidden" name="commission_rule_id" value="{{ (int) $rule['id'] }}">
            <button class="btn secondary">حفظ التعديل</button>
        </form>
    </td>
</tr>
