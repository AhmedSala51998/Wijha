{{-- @preserve-markup --}}
<div class="box">
    <h2>إعادة تقييم أرصدة العملات الأجنبية
    </h2>
    <p>أدخل سعر الإقفال مقابل الريال. يحسب النظام أثره على أرصدة العملات المحفوظة في سطور القيود على حسابات 
        الأصول والالتزامات ويرحل قيد أرباح أو خسائر. لكل عملة وتاريخ قيد واحد؛ صحّح القيد بعكسه قبل إعادة 
        الترحيل.
    </p>
    <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_fx_revalue', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_completion_fx_revalue">
        <input type="hidden" name="return_view" value="fx">
        <label>العملة
            <select name="currency_code">
