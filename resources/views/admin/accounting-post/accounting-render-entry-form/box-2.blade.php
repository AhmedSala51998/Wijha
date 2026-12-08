{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>{!! $receipt ? 'إنشاء سند قبض' : 'إنشاء سند صرف' !!}
            </h2>
            <p>{!! $receipt ? 'إثبات مبلغ داخل الصندوق أو البنك.' : 'إثبات مبلغ مصروف أو مدفوع من الصندوق 
                أو البنك.' !!}
            </p>
        </div>
        <span class="accounting-voucher-mark">{!! $receipt ? 'قبض' : 'صرف' !!}
        </span>
    </div>
    <form method="post" enctype="multipart/form-data" class="accounting-form accounting-voucher-form" action="{{ route($receipt ? 'admin.action.accounting_receipt' : 'admin.action.accounting_payment', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" 
            value="{!! $receipt ? 'accounting_receipt' : 'accounting_payment' !!}">
        <label>تاريخ السند
            <input type="date" name="entry_date" value="{!! date('Y-m-d') !!}" required>
        </label>
        <label>{{ $siteContextService->currentLanguage() === 'en' ? 'Party / recipient' : 'الطرف / المستلم أو المستفيد' }}
            <input name="party" maxlength="190" placeholder="اسم العميل أو المورد" data-voucher-party>
        </label>
        <label>{{ $siteContextService->currentLanguage() === 'en' ? 'External reference / contract (optional)' : 'مرجع خارجي / رقم العقد (اختياري)' }}
            <input name="external_reference" maxlength="100" placeholder="{{ $siteContextService->currentLanguage() === 'en' ? 'Reference or contract number' : 'رقم المرجع أو العقد' }}">
        </label>
        <label>{{ $siteContextService->currentLanguage() === 'en' ? 'Payment method' : 'طريقة القبض / الصرف' }}
            <select name="payment_method" data-payment-method-target required>
                <option value="cash">{{ $siteContextService->currentLanguage() === 'en' ? 'Cash' : 'نقدًا' }}</option>
                <option value="bank_transfer">{{ $siteContextService->currentLanguage() === 'en' ? 'Bank transfer' : 'تحويل بنكي' }}</option>
                <option value="cheque">{{ $siteContextService->currentLanguage() === 'en' ? 'Cheque' : 'شيك' }}</option>
                <option value="card">{{ $siteContextService->currentLanguage() === 'en' ? 'Card' : 'بطاقة' }}</option>
                <option value="electronic">{{ $siteContextService->currentLanguage() === 'en' ? 'Electronic payment' : 'دفع إلكتروني' }}</option>
                <option value="other">{{ $siteContextService->currentLanguage() === 'en' ? 'Other' : 'أخرى' }}</option>
            </select>
        </label>
        <label class="accounting-wide">البيان
            <input name="description" maxlength="250" required placeholder="سبب القبض أو الصرف">
        </label>
        <label class="accounting-wide">ربط بفواتير مفتوحة (اختياري)
            <select name="invoice_id" data-voucher-invoice>
                <option value="0">بدون ربط
                </option>{!! $adminInvoicingService->accountingOpenInvoiceOptions($receipt ? 'sales' : 
                    'purchase') !!}
            </select>
            <small>عند اختيار فاتورة، يحدّث السند رصيدها مباشرة.
            </small>
        </label>
        @if($receipt)
            <label>إلى حساب الصندوق / البنك
                <select 
                    name="cash_account" data-payment-account-source required>{!! 
                    $adminAccountingService->accountingCashAccountOptions() !!}
                </select>
            </label>
            <label data-voucher-counter-account>مقابل حساب
                <select 
                    name="credit_account" required>{!! $adminAccountingService->accountingAccountOptions() 
                    !!}
                </select>
            </label>
        @else()
            <label data-voucher-counter-account>الحساب المدين
                <select 
                    name="debit_account" required>{!! $adminAccountingService->accountingAccountOptions() 
                    !!}
                </select>
            </label>
            <label>من حساب الصندوق / البنك
                <select 
                    name="cash_account" data-payment-account-source required>{!! 
                    $adminAccountingService->accountingCashAccountOptions() !!}
                </select>
            </label>
        @endif()
        <label>المبلغ بالريال
            <input type="number" name="amount" min="0.01" max="999999999" step="0.01" required>
        </label>
        <div class="accounting-wide accounting-attachment-field">@include('admin.accounting-post.accounting-render.attachment-uploader')</div>
        <button class="btn">حفظ وترحيل السند
        </button>
    </form>
</div>
<script>(()=>{const 
    form=document.querySelector(".accounting-voucher-form"),
    invoice=form?.querySelector("[data-voucher-invoice]"),
    counter=form?.querySelector("[data-voucher-counter-account]"),
    party=form?.querySelector("[data-voucher-party]");if(!invoice)return;const sync=()=>{const 
    linked=Number(invoice.value)>0;if(counter){counter.hidden=linked;
    counter.querySelectorAll("select").forEach(x=>x.disabled=linked);}if(linked){const 
    o=invoice.selectedOptions[0];if(party)party.value=o?.dataset.party||party.value;}};
    invoice.addEventListener("change",sync);sync();})();
</script>
<script>(()=>{const form=document.querySelector('.accounting-voucher-form');if(!form)return;const account=form.querySelector('[data-payment-account-source]'),method=form.querySelector('[data-payment-method-target]');if(!account||!method)return;const sync=()=>{const suggested=account.selectedOptions[0]?.dataset.accountPaymentMethod;if(suggested&&[...method.options].some(option=>option.value===suggested))method.value=suggested;};account.addEventListener('change',sync);sync();})();</script>
