{{-- @preserve-markup --}}
<div class="box bankrec-intro">
    <div class="accounting-box-heading">
        <div>
            <h2>التسوية البنكية
            </h2>
            <p>اربط كشف البنك بدفتر الأستاذ، سجّل رسوم البنك أو الإيرادات المباشرة بقيد متوازن، ثم أكمل 
                التسوية عند وصول الفرق إلى صفر.
            </p>
        </div>
    </div>
    <div class="bankrec-steps">
        <span>١. أنشئ كشفًا للفترة
        </span>
        <span>٢. استورد الحركات أو أدخلها
        </span>
        <span>٣. طابق أو سجّل التسويات
        </span>
        <span>٤. راجع الفرق ثم أكمل
        </span>
    </div>
</div>
<div class="box bankrec-create-box">
    <div class="accounting-box-heading">
        <div>
            <h2>بدء تسوية جديدة
            </h2>
            <p>أنشئ مسودة للفترة والحساب، ثم ارفع كشف البنك وراجعه قبل المطابقة والإكمال.
            </p>
        </div>
    </div>
    <form method="post" class="accounting-form bankrec-create-form" action="{{ route('admin.action.accounting_bankrec_create', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_bankrec_create">
        <input type="hidden" name="return_view" value="bank">
        <label>حساب البنك
            <select name="account_id" required>
                <option value="">اختر الحساب
                </option>
