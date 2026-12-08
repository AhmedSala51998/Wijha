{{-- @preserve-markup --}}
<details class="accounting-supplier-payment-mini">
    <summary>سداد المورد</summary>
    <p>المتبقي للمورد: <strong>{{ number_format($supplierBalance, 2) }} ر.س</strong></p>
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.action.accounting_control_settlement', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_settlement">
        <input type="hidden" name="return_view" value="invoices">
        <input type="hidden" name="settlement_mode" value="supplier_payment">
        <input type="hidden" name="invoice_id" value="{{ (int) $invoiceId }}">
        <input type="date" name="settlement_date" value="{{ date('Y-m-d') }}" required>
        <input type="number" name="amount" min="0.01" max="{{ number_format($supplierBalance, 2, '.', '') }}" step="0.01" placeholder="المبلغ المدفوع للمورد" required>
        <select name="cash_account_id" data-payment-account-source required>{!! $adminAccountingService->accountingCashAccountOptions() !!}</select>
        <select name="payment_method" data-payment-method-target aria-label="طريقة سداد المورد">
            <option value="cash">نقدًا</option>
            <option value="bank_transfer">تحويل بنكي</option>
            <option value="cheque">شيك</option>
            <option value="card" selected>بطاقة / شبكة</option>
            <option value="electronic">دفع إلكتروني</option>
            <option value="other">أخرى</option>
        </select>
        <input name="reference" maxlength="100" placeholder="مرجع الدفع / آخر أرقام البطاقة">
        <div class="accounting-attachment-field" style="flex:1 1 100%">@include('admin.accounting-post.accounting-render.attachment-uploader')</div>
        <button class="btn secondary">صرف للمورد</button>
    </form>
</details>
<script>(()=>{const form=document.currentScript?.previousElementSibling?.querySelector('form');if(!form)return;const account=form.querySelector('[data-payment-account-source]'),method=form.querySelector('[data-payment-method-target]');if(!account||!method)return;const sync=()=>{const suggested=account.selectedOptions[0]?.dataset.accountPaymentMethod;if(suggested&&[...method.options].some(option=>option.value===suggested))method.value=suggested;};account.addEventListener('change',sync);sync();})();</script>
