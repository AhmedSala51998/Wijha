{{-- @preserve-markup --}}
<div class="checkout-grid">
    <div class="box">
        <h2>إقفال الفترات المحاسبية
        </h2>
        <p>الإقفال يمنع القيود والفواتير والسندات داخل الفترة. يمكن إعادة فتحها مع تسجيل المستخدم والتاريخ.
        </p>
        <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_control_period', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="accounting_control_period">
            <input type="hidden" name="return_view" value="controls">
            <label>من
                <input type="date" name="period_start" required>
            </label>
            <label>إلى
                <input type="date" name="period_end" required>
            </label>
            <label class="accounting-wide">ملاحظة
                <input name="note" maxlength="250">
            </label>
            <button class="btn">إقفال الفترة
            </button>
        </form>
    </div>
    <div class="box">
        <h2>الفترات
        </h2>
        <div class="accounting-table">
            <table>
                <thead>
                    <tr>
                        <th>من
                        </th>
                        <th>إلى
                        </th>
                        <th>الحالة
                        </th>
                        <th>أقفلها
                        </th>
                        <th>إجراء
                        </th>
                    </tr>
                </thead>
                <tbody>
