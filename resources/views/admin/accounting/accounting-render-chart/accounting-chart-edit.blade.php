{{-- @preserve-markup --}}
<details class="accounting-chart-edit">
    <summary>تعديل
    </summary>
    <form method="post" action="{{ route('admin.action.accounting_account_update', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_account_update">
        <input type="hidden" name="account_id" value="{!! $id !!}">
        <label>اسم الحساب
            <input name="name_ar" maxlength="120" value="{{ $row['name_ar'] }}" required>
        </label>
        <label>الاسم بالإنجليزي
            <input name="name_en" lang="en" dir="ltr" maxlength="160" value="{{ $row['name_en'] ?? '' }}">
        </label>{!! (bool) $row['is_group'] ? '
        <input type="hidden" name="active" value="1">
        <span>الحساب التجميعي يبقى نشطًا.
        </span>' : '
        <label class="accounting-chart-active">
            <input type="checkbox" name="active" 
                value="1"' . ((int) $row['active'] ? ' checked' : '') . '> نشط لاستقبال القيود
        </label>' !!}
        <button class="btn secondary">حفظ
        </button>
    </form>
</details>
