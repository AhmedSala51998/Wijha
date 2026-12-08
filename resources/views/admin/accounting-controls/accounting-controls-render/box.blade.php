{{-- @preserve-markup --}}
</tbody>
</table>
</div>
</div>
<div class="box">
    <h2>العملات وأسعار الصرف
    </h2>
    <p>العملة الوظيفية هي الريال السعودي. في قيد اليومية أدخل السعر يدويًا بالريال لكل وحدة؛ المبالغ 
        الأصلية تحفظ بجانب أرصدة الريال.
    </p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_control_currency', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_currency">
        <input type="hidden" name="return_view" value="dimensions">
        <label>رمز العملة
            <input name="currency_code" maxlength="3" required placeholder="USD">
        </label>
        <label>اسم العملة
            <input name="name_ar" maxlength="80" required>
        </label>
        <label>الاسم بالإنجليزي
            <input name="name_en" lang="en" dir="ltr" maxlength="160">
        </label>
        <button class="btn">إضافة / تفعيل عملة
        </button>
    </form>
    <div class="accounting-table">
        <table>
            <thead>
                <tr>
                    <th>الرمز
                    </th>
                    <th>العملة
                    </th>
                </tr>
            </thead>
            <tbody>
