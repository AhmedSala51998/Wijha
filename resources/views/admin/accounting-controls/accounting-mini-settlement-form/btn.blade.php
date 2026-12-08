{{-- @preserve-markup --}}
<details>
    <summary>تسجيل
    </summary>
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.action.accounting_control_settlement', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_settlement">
        <input type="hidden" name="return_view" value="invoices">
        <input type="hidden" name="settlement_mode" value="{!! $mode !!}">
        <input type="hidden" name="invoice_id" value="{!! $invoiceId !!}">
        <input type="date" name="settlement_date" value="{!! date('Y-m-d') !!}" required>
        <input type="number" name="amount" min="0.01" step="0.01" 
            placeholder="المبلغ الإجمالي المحصل" required>{!! $fee !!}
        <select 
            name="cash_account_id" data-payment-account-source required>{!! $adminAccountingService->accountingCashAccountOptions() !!}
        </select>
        <select name="payment_method" data-payment-method-target required aria-label="{{ $siteContextService->currentLanguage() === 'en' ? 'Payment method' : 'طريقة القبض أو الصرف' }}">
            <option value="cash">{{ $siteContextService->currentLanguage() === 'en' ? 'Cash' : 'نقدًا' }}</option>
            <option value="bank_transfer" selected>{{ $siteContextService->currentLanguage() === 'en' ? 'Bank transfer' : 'تحويل بنكي' }}</option>
            <option value="cheque">{{ $siteContextService->currentLanguage() === 'en' ? 'Cheque' : 'شيك' }}</option>
            <option value="card">{{ $siteContextService->currentLanguage() === 'en' ? 'Card' : 'بطاقة' }}</option>
            <option value="electronic">{{ $siteContextService->currentLanguage() === 'en' ? 'Electronic payment' : 'دفع إلكتروني' }}</option>
            <option value="other">{{ $siteContextService->currentLanguage() === 'en' ? 'Other' : 'أخرى' }}</option>
        </select>
        <input name="reference" maxlength="100" placeholder="مرجع اختياري">
        <div class="accounting-attachment-field" style="flex:1 1 100%">@include('admin.accounting-post.accounting-render.attachment-uploader')</div>
        <button class="btn secondary">{!! $type === 'sales' ? 'قبض' : 'صرف' !!}
        </button>
    </form>
</details>
<script>(()=>{const form=document.currentScript?.previousElementSibling?.querySelector('form');if(!form)return;const account=form.querySelector('[data-payment-account-source]'),method=form.querySelector('[data-payment-method-target]');if(!account||!method)return;const sync=()=>{const suggested=account.selectedOptions[0]?.dataset.accountPaymentMethod;if(suggested&&[...method.options].some(option=>option.value===suggested))method.value=suggested;};account.addEventListener('change',sync);sync();})();</script>
