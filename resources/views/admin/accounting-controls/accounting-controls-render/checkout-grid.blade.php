{{-- @preserve-markup --}}
<div class="checkout-grid accounting-dimensions-grid">
    <div class="box">
        <h2>مراكز التكلفة
        </h2>
        <p>أنشئ مركزًا ثم اسنده لكل سطر قيد لتصنيف تكاليف الطيران والفنادق والإدارة.
        </p>
        <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_control_cost_center', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="accounting_control_cost_center">
            <input type="hidden" name="return_view" value="dimensions">
            <label>الرمز
                <input name="code" maxlength="20" required>
            </label>
            <label>الاسم
                <input name="name_ar" maxlength="120" required>
            </label>
        <label>الاسم بالإنجليزي
            <input name="name_en" lang="en" dir="ltr" maxlength="160">
        </label>
            <button class="btn">إضافة مركز
            </button>
        </form>
        <div class="accounting-table">
            <table>
                <thead>
                    <tr>
                        <th>الرمز
                        </th>
                        <th>المركز
                        </th>
                        <th>الحالة
                        </th>
                    </tr>
                </thead>
                <tbody>
