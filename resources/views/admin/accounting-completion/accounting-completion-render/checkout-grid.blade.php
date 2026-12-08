{{-- @preserve-markup --}}
<div class="checkout-grid">
    <div class="box">
        <h2>إضافة موظف إلى سجل الرواتب
        </h2>
        <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_employee', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="accounting_completion_employee">
            <input type="hidden" name="return_view" value="payroll">
            <label>اسم الموظف
                <input name="employee_name" maxlength="190" required>
            </label>
            <label>رقم مرجعي · اختياري
                <input name="employee_reference" maxlength="80">
            </label>
            <label>الراتب الشهري الإجمالي بالريال
                <input type="number" name="monthly_salary" min="0.01" step="0.01" required>
            </label>
            <button class="btn">إضافة موظف
            </button>
        </form>
    </div>
    <div class="box">
        <h2>استحقاق الرواتب
        </h2>
        <p>ينشئ قيد مصروف رواتب مقابل رواتب مستحقة؛ استخدم سند صرف عند الدفع. لا يحسب هذا الجزء التأمينات 
            أو الاستقطاعات أو ملفات حماية الأجور.
        </p>
        <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_payroll', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="accounting_completion_payroll">
            <input type="hidden" name="return_view" value="payroll">
            <label>شهر الرواتب
                <input type="month" name="period_month" value="{!! date('Y-m') !!}" required>
            </label>
            <label>تاريخ الاستحقاق / الترحيل
                <input type="date" name="payment_date" value="{!! date('Y-m-d') !!}" required>
            </label>
            <button class="btn">ترحيل استحقاق الشهر
            </button>
        </form>
    </div>
</div>
