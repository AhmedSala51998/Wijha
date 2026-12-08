{{-- @preserve-markup --}}
<div class="box">
    <h2>إضافة حركة من كشف البنك
    </h2>
    <p>أدخل الحركة يدويًا ثم طابقها بقيد مرحّل على حساب البنك نفسه. لا يوجد استيراد آلي من البنك.
    </p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_control_bank_line', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_bank_line">
        <input type="hidden" name="return_view" value="bank">
        <label>حساب البنك
            <select 
                name="account_id" required>{!! $adminAccountingService->accountingCashAccountOptions() !!}
            </select>
        </label>
        <label>التاريخ
            <input type="date" name="statement_date" value="{!! date('Y-m-d') !!}" required>
        </label>
        <label>الوصف
            <input name="description" maxlength="250" required>
        </label>
        <label>المرجع
            <input name="reference" maxlength="100">
        </label>
        <label>المبلغ: الإيداع موجب والسحب سالب
            <input type="number" name="signed_amount" step="0.01" required>
        </label>
        <button class="btn">إضافة الحركة
        </button>
    </form>
</div>
