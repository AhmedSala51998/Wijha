{{-- @preserve-markup --}}
@if(!$queue->count())
    <tr>
        <td colspan="8">لا توجد حجوزات مدفوعة تنتظر الفاتورة.
        </td>
    </tr>
@endif()
</tbody>
</table>
</div>
</div>
<div class="box accounting-invoice-form-box">
    <div class="accounting-box-heading">
        <div>
            <h2>إصدار فاتورة ضريبية
            </h2>
            <p>اربط الحجز واختر المورد من القائمة القابلة للبحث؛ تظهر شركات الطيران والفنادق المضافة في قواعد العمولة النشطة، ويحدد النظام المورد تلقائيًا إذا طابق الحجز إحدى هذه القواعد. سيحسب النظام حصة وجهة وVAT ومستحق 
                المورد قبل إصدار الفاتورة. ويمكنك إيقاف التوزيع التلقائي لإدخال البنود يدويًا.
            </p>
        </div>
        <a class="btn secondary" href="/admin/accounting?view=settings">بيانات المنشأة
        </a>
    </div>
    <form method="post" enctype="multipart/form-data" class="accounting-form accounting-invoice-form" data-invoice-form 
        data-vat-rate="{{ $settings['standard_vat_rate'] }}" 
        data-commission-rules="{{ json_encode($commissionClientRules, JSON_UNESCAPED_UNICODE | 
        JSON_UNESCAPED_SLASHES) }}"
        data-supplier-rates="{{ json_encode($commissionConfiguredRates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
        data-inactive-suppliers="{{ json_encode($commissionInactiveSuppliers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
        data-inline-rule-url="{{ route('admin.action.accounting_commission_rule_inline') }}"
        data-inline-rule-fallback-url="{{ route('admin.action.accounting_commission_rule') }}"
        action="{{ route('admin.action.accounting_invoice', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_invoice">
        <label>نوع المستند
            <select name="invoice_type" data-invoice-type>
                <option value="sales">فاتورة مبيعات
                </option>
                <option value="purchase">فاتورة مشتريات
                </option>
            </select>
        </label>
        <label data-sales-category>تصنيف فاتورة البيع
            <select name="document_category" data-invoice-category>
                <option value="tax">فاتورة ضريبية
                </option>
                <option value="simplified">فاتورة ضريبية مبسطة
                </option>
            </select>
        </label>
        <label>تاريخ الإصدار
            <input type="date" name="issue_date" value="{!! date('Y-m-d') !!}" required>
        </label>
        <label data-sales-booking>ربط بحجز (اختياري)
            <select 
                name="booking_id" data-booking-select>{!! 
                $adminInvoicingService->accountingInvoiceBookingOptions() !!}
            </select>
        </label>
        <div class="accounting-invoice-supplier" data-sales-supplier>
            <label for="invoice-supplier">شركة الطيران / الفندق المستحق لها المبلغ</label>
            <select id="invoice-supplier" name="supplier_name" data-supplier-input>
                <option value="">اختر شركة الطيران أو الفندق من قواعد العمولات</option>
                <optgroup label="الطيران" data-supplier-kind="flight">
                    @foreach ($commissionSupplierOptions['flight'] ?? [] as $supplierOption)
                        <option value="{{ $supplierOption['name'] }}" data-supplier-kind="flight">
                            {{ $supplierOption['name'] }} · {{ number_format($supplierOption['commission_percent'], 2) }}%
                        </option>
                    @endforeach
                </optgroup>
                <optgroup label="الفنادق" data-supplier-kind="hotel">
                    @foreach ($commissionSupplierOptions['hotel'] ?? [] as $supplierOption)
                        <option value="{{ $supplierOption['name'] }}" data-supplier-kind="hotel">
                            {{ $supplierOption['name'] }} · {{ number_format($supplierOption['commission_percent'], 2) }}%
                        </option>
                    @endforeach
                </optgroup>
            </select>
            <small class="accounting-supplier-warning" data-supplier-warning aria-live="polite">
                <span data-supplier-warning-text>إذا لم يكن مورد الحجز مضافًا للعمولات، أضفه من هنا.</span>
                <button type="button" class="accounting-supplier-warning-action" data-open-supplier-modal
                    aria-haspopup="dialog" aria-controls="accounting-supplier-dialog"
                    onclick="const dialog=document.getElementById('accounting-supplier-dialog'); if (dialog && !dialog.open) { if (dialog.showModal) dialog.showModal(); else dialog.setAttribute('open','') }">
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    إضافة المورد إلى العمولات
                </button>
            </small>
        </div>
        <label class="checkbox-label" data-auto-commission-wrap>
            <input type="checkbox" name="auto_commission" 
                value="1" data-auto-commission {!! (int) ($input->query('booking_id') ?? 0) > 0 ? 'checked' 
                : '' !!}> احتساب عمولة وجهة ومستحق المورد تلقائيًا
        </label>
        <div class="accounting-commission-preview" data-auto-preview hidden>
        </div>
        <label class="checkbox-label" data-sales-receipt-wrap>
            <input type="hidden" name="issue_receipt" value="0">
            <input type="checkbox" name="issue_receipt" value="1" data-issue-receipt>
            إصدار سند قبض وتحصيل كامل الفاتورة عند الإصدار
        </label>
        <label data-receipt-cash-wrap hidden>
            حساب الصندوق / البنك الذي استلم المبلغ
            <select name="receipt_cash_account_id" data-receipt-cash data-payment-account-source disabled>
                {!! $adminAccountingService->accountingCashAccountOptions() !!}
            </select>
            <select name="receipt_payment_method" data-payment-method-target aria-label="{{ $siteContextService->currentLanguage() === 'en' ? 'Receipt method' : 'طريقة القبض' }}">
                <option value="cash">{{ $siteContextService->currentLanguage() === 'en' ? 'Cash' : 'نقدًا' }}</option>
                <option value="bank_transfer">{{ $siteContextService->currentLanguage() === 'en' ? 'Bank transfer' : 'تحويل بنكي' }}</option>
                <option value="cheque">{{ $siteContextService->currentLanguage() === 'en' ? 'Cheque' : 'شيك' }}</option>
                <option value="card">{{ $siteContextService->currentLanguage() === 'en' ? 'Card' : 'بطاقة' }}</option>
                <option value="electronic">{{ $siteContextService->currentLanguage() === 'en' ? 'Electronic payment' : 'دفع إلكتروني' }}</option>
                <option value="other">{{ $siteContextService->currentLanguage() === 'en' ? 'Other' : 'أخرى' }}</option>
            </select>
        </label>
        <label>اسم العميل / المورد
            <input name="counterparty_name" maxlength="190" required>
        </label>
        <label>الرقم الضريبي للطرف المقابل
            <input name="counterparty_vat_number" inputmode="numeric" maxlength="15" 
                placeholder="15 رقمًا إذا كان مسجلًا">
        </label>
        <label>العنوان
            <input name="counterparty_address" maxlength="250">
        </label>
        <label>رقم فاتورة المورد / مرجع
            <input name="counterparty_reference" maxlength="80">
        </label>
        <div class="accounting-invoice-lines-wrap" data-manual-lines>
            <table class="accounting-invoice-lines">
                <thead>
                    <tr>
                        <th>البيان
                        </th>
                        <th>الحساب
                        </th>
                        <th>الكمية
                        </th>
                        <th>سعر الوحدة قبل الضريبة
                        </th>
                        <th>المعالجة الضريبية
                        </th>
                        <th>مركز التكلفة
                        </th>
                        <th>
                        </th>
                    </tr>
                </thead>
                <tbody data-invoice-lines>
                    <tr class="accounting-invoice-row">
                        <td data-label="البيان">
                            <input name="lines[description][]" required maxlength="250" 
                                placeholder="وصف الخدمة أو المنتج">
                        </td>
                        <td data-label="الحساب">
                            <select data-panel-portal="true"
                                name="lines[account_id][]" required>{!! 
                                $adminInvoicingService->accountingInvoiceAccountOptions() !!}
                            </select>
                        </td>
                        <td data-label="الكمية">
                            <input name="lines[quantity][]" type="number" min="0.001" step="0.001" 
                                value="1" required>
                        </td>
                        <td data-label="سعر الوحدة">
                            <input name="lines[unit_price][]" type="number" min="0" step="0.01" required>
                        </td>
                        <td data-label="المعالجة الضريبية">
                            <select name="lines[tax_category][]" data-panel-portal="true">
                            <option value="standard">قياسي · {{ $settings['standard_vat_rate'] }}%
                            </option>
                            <option value="zero">نسبة صفر
                            </option>
                            <option value="exempt">معفى
                            </option>
                            </select>
                        </td>
                        <td data-label="مركز التكلفة">
                            <select data-panel-portal="true"
                                name="lines[cost_center_id][]">{!! 
                                $adminAccountingControlsService->accountingCostCenterOptions() !!}
                            </select>
                        </td>
                        <td data-label="إجراء">
                            <button type="button" class="accounting-remove-line" aria-label="حذف البند">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" 
                                aria-hidden="true">
                            <path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/>
                            </svg>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <template data-invoice-line-template>
                <tr class="accounting-invoice-row">
                    <td data-label="البيان">
                        <input name="lines[description][]" maxlength="250" 
                            placeholder="وصف الخدمة أو المنتج">
                    </td>
                    <td data-label="الحساب">
                        <select data-panel-portal="true"
                            name="lines[account_id][]">{!! 
                            $adminInvoicingService->accountingInvoiceAccountOptions() !!}
                        </select>
                    </td>
                    <td data-label="الكمية">
                        <input name="lines[quantity][]" type="number" min="0.001" step="0.001" value="1">
                    </td>
                    <td data-label="سعر الوحدة">
                        <input name="lines[unit_price][]" type="number" min="0" step="0.01">
                    </td>
                    <td data-label="المعالجة الضريبية">
                        <select name="lines[tax_category][]" data-panel-portal="true">
                            <option value="standard">قياسي · {{ $settings['standard_vat_rate'] }}%
                            </option>
                            <option value="zero">نسبة صفر
                            </option>
                            <option value="exempt">معفى
                            </option>
                        </select>
                    </td>
                    <td data-label="مركز التكلفة">
                        <select data-panel-portal="true"
                            name="lines[cost_center_id][]">{!! 
                            $adminAccountingControlsService->accountingCostCenterOptions() !!}
                        </select>
                    </td>
                    <td data-label="إجراء">
                        <button type="button" class="accounting-remove-line" aria-label="حذف البند">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" 
                                aria-hidden="true">
                            <path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/>
                            </svg>
                        </button>
                    </td>
                </tr>
            </template>
        </div>
        <div class="accounting-wide accounting-attachment-field">@include('admin.accounting-post.accounting-render.attachment-uploader')</div>
        <div class="accounting-invoice-actions">
            <button type="button" class="btn secondary" data-add-invoice-line>إضافة بند
            </button>
            <div class="accounting-invoice-preview">
                <span>الإجمالي قبل الضريبة: 
                    <b data-invoice-net>0.00
                    </b> ر.س
                </span>
                <span>الضريبة: 
                    <b data-invoice-vat>0.00
                    </b> ر.س
                </span>
                <strong>الإجمالي شامل الضريبة: 
                    <b data-invoice-total>0.00
                    </b> ر.س
                </strong>
            </div>
            <button class="btn">إصدار الفاتورة وترحيل القيد
            </button>
        </div>
        <p 
            class="muted accounting-invoice-note">الفاتورة قابلة للطباعة من النظام. لا يوجد إرسال أو ربط 
            بمنصة هيئة الزكاة والضريبة ضمن هذا التحديث.
        </p>
    </form>
    <dialog class="accounting-supplier-modal" id="accounting-supplier-dialog" data-supplier-modal
        aria-labelledby="accounting-supplier-title">
        <section class="accounting-supplier-dialog" role="dialog" aria-modal="true"
            aria-labelledby="accounting-supplier-title">
            <div class="accounting-box-heading">
                <div>
                    <h2 id="accounting-supplier-title" data-supplier-modal-title>إضافة مورد إلى قواعد العمولات</h2>
                    <p data-supplier-modal-subtitle>المورد الصحيح للحجز غير مضاف كنسبة فعّالة. أضف النسبة هنا ليتم اختياره للفاتورة.</p>
                </div>
                <button type="submit" form="accounting-supplier-rule-form" formmethod="dialog"
                    class="btn secondary accounting-supplier-dialog-close"
                    data-close-supplier-modal aria-label="إغلاق">×</button>
            </div>
            <form id="accounting-supplier-rule-form" method="post" novalidate
                action="/admin/actions/accounting-commission-rule-inline"
                class="accounting-form accounting-supplier-rule-form" data-supplier-rule-form>
                <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                <input type="hidden" name="inline" value="1">
                <input type="hidden" name="booking_id" data-rule-booking-id value="{{ (int) ($selectedBookingId ?? 0) }}">
                <input type="hidden" name="service_kind" data-rule-kind-value
                    value="{{ in_array($selectedBookingKind ?? '', ['flight', 'hotel'], true) ? $selectedBookingKind : 'flight' }}">
                <label>نوع الخدمة
                    <select data-rule-kind-display>
                        <option value="flight"{{ ($selectedBookingKind ?? '') === 'flight' ? ' selected' : '' }}>الطيران</option>
                        <option value="hotel"{{ ($selectedBookingKind ?? '') === 'hotel' ? ' selected' : '' }}>الفنادق</option>
                    </select>
                </label>
                <label>اسم المورد كما في التذكرة
                    <input name="supplier_name" data-rule-supplier-name maxlength="190"
                        value="{{ $selectedBookingSupplier ?? '' }}" required>
                </label>
                <label>عمولة وجهة %
                    <input type="number" name="commission_percent" data-rule-percent min="0.01" max="99.99"
                        step="0.01" required>
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="active" value="1" checked required> تفعيل القاعدة
                </label>
                <div class="wijha-toast is-error accounting-supplier-rule-error" data-rule-error role="alert"
                    aria-atomic="true" tabindex="-1" hidden>
                    <span class="wijha-toast-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round">
                            <circle cx="12" cy="12" r="8"/><path d="M12 8v5m0 3h.01"/>
                        </svg>
                    </span>
                    <div class="wijha-toast-content">
                        <strong data-rule-error-title>تنبيه</strong>
                        <p class="wijha-toast-message" data-rule-error-message></p>
                    </div>
                    <button type="button" class="wijha-toast-close" data-clear-supplier-error
                        aria-label="إغلاق الرسالة">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round"><path d="m7 7 10 10M17 7 7 17"/></svg>
                    </button>
                </div>
                <div class="accounting-supplier-dialog-actions">
                    <button class="btn" type="submit" data-save-supplier-rule>حفظ وإضافة المورد</button>
                    <button class="btn secondary" type="submit" formmethod="dialog"
                        data-close-supplier-modal formnovalidate>إلغاء</button>
                </div>
            </form>
        </section>
    </dialog>
</div>
<script 
    src="/assets/accounting-invoices.js?v={!! (string) 
    @filemtime(public_path('assets/accounting-invoices.js')) !!}&amp;rev=modal-error-shared-toast-v23" defer>
</script>
<script>(()=>{const root=document.querySelector('[data-receipt-cash-wrap]');if(!root)return;const account=root.querySelector('[data-payment-account-source]'),method=root.querySelector('[data-payment-method-target]');if(!account||!method)return;const sync=()=>{const suggested=account.selectedOptions[0]?.dataset.accountPaymentMethod;if(suggested&&[...method.options].some(option=>option.value===suggested))method.value=suggested;};account.addEventListener('change',sync);sync();})();</script>
