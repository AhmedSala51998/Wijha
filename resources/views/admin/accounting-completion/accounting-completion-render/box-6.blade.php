{{-- @preserve-markup --}}
<div class="box">
    <h2>إضافة أصل ثابت</h2>
    <p>ينشئ النظام فاتورة مشتريات ويرحّل قيدها دائمًا. اختر حالة السداد: الكامل أو الجزئي يصدر سند صرف بالمبلغ المدفوع، وغير المدفوع يبقى مستحقًا للمورد ويمكن صرفه لاحقًا من تفاصيل الفاتورة. تُستنتج طريقة الصرف من حساب الصندوق أو البنك المختار.</p>
    <form method="post" enctype="multipart/form-data" class="accounting-form" action="{{ route('admin.action.accounting_completion_asset', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_completion_asset">
        <input type="hidden" name="return_view" value="assets">
        <label>اسم الأصل<input name="asset_name" maxlength="190" required></label>
        <label>اسم المورد<input name="supplier_name" maxlength="190" required></label>
        <label>رقم فاتورة المورد<input name="supplier_invoice_reference" maxlength="80" required></label>
        <label>الرقم الضريبي للمورد · اختياري<input name="supplier_vat_number" inputmode="numeric" pattern="[0-9]{15}" maxlength="15"></label>
        <label>رمز الأصل<input name="asset_code" maxlength="80"></label>
        <label>الرقم التسلسلي<input name="serial_number" maxlength="120"></label>
        <label>الموقع<input name="location" maxlength="190"></label>
        <label>تاريخ الاقتناء<input type="date" name="acquisition_date" value="{!! date('Y-m-d') !!}" required></label>
        <label>تاريخ بدء الاستخدام<input type="date" name="in_service_date" value="{!! date('Y-m-d') !!}" required></label>
        <label>التكلفة قبل الضريبة بالريال<input type="number" name="cost" min="0.01" step="0.01" required></label>
        <label>معاملة ضريبة المشتريات<select name="tax_category" required><option value="standard">خاضعة للنسبة القياسية</option><option value="zero">نسبة صفرية</option><option value="exempt">معفاة</option></select></label>
        <label>حالة السداد<select name="payment_status" id="asset-payment-status" required><option value="">اختر حالة السداد</option><option value="full">مدفوع بالكامل الآن</option><option value="partial">مدفوع جزئيًا الآن</option><option value="unpaid">غير مدفوع / آجل</option></select></label>
        <div id="asset-payment-fields" hidden style="flex:1 1 100%;gap:12px;flex-wrap:wrap;align-items:end">
            <label id="asset-paid-amount-field" hidden style="display:none">المبلغ المدفوع الآن بالريال<input type="number" name="paid_amount" min="0.01" step="0.01"></label>
            <p id="asset-full-payment-note" hidden style="display:none;flex:1 1 100%">سيستخدم النظام إجمالي فاتورة المشتريات كسند صرف.</p>
            <label>حساب السداد · الصندوق أو البنك<select name="cash_account_id">{!! $adminAccountingService->accountingCashAccountOptions() !!}</select></label>
        </div>
        <label>العمر الإنتاجي · شهر<input type="number" name="useful_life_months" min="1" max="600" required></label>
        <label>القيمة المتبقية<input type="number" name="residual_value" min="0" step="0.01" value="0"></label>
        <label>طريقة الإهلاك<select name="depreciation_method" required><option value="straight_line">القسط الثابت</option><option value="declining_balance">القسط المتناقص</option></select></label>
        <label>نسبة الإهلاك السنوية · للمتناقص<input type="number" name="declining_rate" min="0.001" max="100" step="0.001" value="20"></label>
        <label>حساب الأصل<select name="asset_account_id" required>{!! $adminAccountingService->accountingAccountOptions('asset') !!}</select></label>
        <div class="accounting-attachment-field" style="flex:1 1 100%">@include('admin.accounting-post.accounting-render.attachment-uploader')</div>
        <button class="btn">تسجيل الأصل وفاتورة المشتريات</button>
    </form>
</div>
<script>
(() => {
    const status = document.getElementById('asset-payment-status');
    const fields = document.getElementById('asset-payment-fields');
    const account = fields?.querySelector('[name="cash_account_id"]');
    const amountField = document.getElementById('asset-paid-amount-field');
    const amount = amountField?.querySelector('[name="paid_amount"]');
    const fullNote = document.getElementById('asset-full-payment-note');
    if (!status || !fields || !account || !amountField || !amount || !fullNote) return;
    const refresh = () => {
        const paid = status.value === 'full' || status.value === 'partial';
        fields.hidden = !paid;
        fields.style.display = paid ? 'flex' : 'none';
        account.required = paid;
        amountField.hidden = status.value !== 'partial';
        amountField.style.display = status.value === 'partial' ? 'grid' : 'none';
        amount.required = status.value === 'partial';
        fullNote.hidden = status.value !== 'full';
        fullNote.style.display = status.value === 'full' ? 'block' : 'none';
        if (status.value !== 'partial') amount.value = '';
        if (!paid) account.value = '';
    };
    status.addEventListener('change', refresh);
    refresh();
})();
</script>
<div class="box">
    <h2>ترحيل الإهلاك</h2>
    <p>يمكن الترحيل يدويًا أو آليًا مرة شهريًا. كل أصل وشهر له قيد واحد فقط.</p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_depreciate', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_completion_depreciate">
        <input type="hidden" name="return_view" value="assets">
        <label>الأصل<select name="asset_id" required><option value="">اختر الأصل</option>{!! $assetOptions !!}</select></label>
        <label>شهر الإهلاك<input type="month" name="depreciation_month" value="{!! date('Y-m') !!}" required></label>
        <button class="btn">إنشاء قيد الإهلاك</button>
    </form>
    <p>يمكن ترحيل الإهلاك يدويًا من النموذج أعلاه، أو تلقائيًا في اليوم الأول من الشهر عن الشهر السابق عند تشغيل مجدول Laravel على الخادم.</p>
</div>

<div class="box">
    <h2>بيع أو استبعاد أو إعادة تقييم أصل</h2>
    <p>كل حركة تنشئ قيدًا متوازنًا وسجلًا مرتبطًا بالأصل. البيع والاستبعاد يوقفان الأصل بعد الترحيل.</p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_asset_operation', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_completion_asset_operation">
        <input type="hidden" name="return_view" value="assets">
        <label>الأصل<select name="asset_id" required><option value="">اختر الأصل</option>{!! $assetOptions !!}</select></label>
        <label>نوع الحركة<select name="operation_type" required><option value="sale">بيع</option><option value="writeoff">استبعاد / شطب</option><option value="revaluation">إعادة تقييم</option></select></label>
        <label>تاريخ الحركة<input type="date" name="operation_date" value="{!! date('Y-m-d') !!}" required></label>
        <label>متحصل البيع<input type="number" name="proceeds" min="0" step="0.01" value="0"></label>
        <label>القيمة الدفترية الجديدة عند إعادة التقييم<input type="number" name="target_book_value" min="0" step="0.01" value="0"></label>
        <label>حساب الصندوق / البنك<select name="cash_account_id">{!! $adminAccountingService->accountingCashAccountOptions() !!}</select></label>
        <label>حساب المكسب<select name="gain_account_id">{!! $adminAccountingService->accountingAccountOptions('revenue') !!}</select></label>
        <label>حساب الخسارة<select name="loss_account_id">{!! $adminAccountingService->accountingAccountOptions('expense') !!}</select></label>
        <label>ملاحظات<input name="notes" maxlength="250"></label>
        <button class="btn">ترحيل الحركة</button>
    </form>
</div>
