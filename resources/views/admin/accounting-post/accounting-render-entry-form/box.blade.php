{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>قيد يومية جديد
            </h2>
            <p>أضف سطرين أو أكثر، ويجب تساوي إجمالي المدين والدائن بعملة القيد.
            </p>
        </div>
    </div>
    <form method="post" enctype="multipart/form-data" class="accounting-form accounting-journal-form" action="{{ route('admin.action.accounting_journal', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_journal">
        <label>تاريخ القيد
            <input type="date" name="entry_date" value="{!! date('Y-m-d') !!}" required>
        </label>
        <label>العملة
            <select 
                name="currency_code">{!! $adminAccountingControlsService->accountingCurrencyOptions() !!}
            </select>
        </label>
        <label>سعر الصرف إلى الريال
            <input name="exchange_rate" type="number" min="0.00000001" step="0.00000001" value="1" required>
            <small>أدخل قيمة وحدة العملة بالريال.
            </small>
        </label>
        <label class="accounting-wide">البيان
            <input name="description" maxlength="250" required>
        </label>
        <label>الطرف / المرجع
            <input name="party" maxlength="190">
        </label>
        <div class="accounting-wide accounting-attachment-field">@include('admin.accounting-post.accounting-render.attachment-uploader')</div>
        <div class="accounting-journal-lines" data-journal-lines>
            <div class="accounting-journal-row">
                <select name="lines[account_id][]">{!! $options !!}
                </select>
                <input name="lines[description][]" maxlength="250" placeholder="{{ request()->query('lang', $siteContextService->currentLanguage()) === 'en' ? 'Line description (optional)' : 'بيان الحركة (اختياري)' }}">
                <input name="lines[debit][]" type="number" min="0" step="0.01" placeholder="مدين">
                <input name="lines[credit][]" type="number" min="0" step="0.01" placeholder="دائن">
                <select 
                    name="lines[cost_center_id][]">{!! 
                    $adminAccountingControlsService->accountingCostCenterOptions() !!}
                </select>
                <button type="button" class="accounting-remove-line" aria-label="حذف السطر">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" 
                        aria-hidden="true">
                        <path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/>
                    </svg>
                </button>
            </div>
            <div class="accounting-journal-row">
                <select name="lines[account_id][]">{!! $options !!}
                </select>
                <input name="lines[description][]" maxlength="250" placeholder="{{ request()->query('lang', $siteContextService->currentLanguage()) === 'en' ? 'Line description (optional)' : 'بيان الحركة (اختياري)' }}">
                <input name="lines[debit][]" type="number" min="0" step="0.01" placeholder="مدين">
                <input name="lines[credit][]" type="number" min="0" step="0.01" placeholder="دائن">
                <select 
                    name="lines[cost_center_id][]">{!! 
                    $adminAccountingControlsService->accountingCostCenterOptions() !!}
                </select>
                <button type="button" class="accounting-remove-line" aria-label="حذف السطر">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" 
                        aria-hidden="true">
                        <path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="accounting-journal-actions">
            <button type="button" class="btn secondary" data-add-line>إضافة سطر
            </button>
            <button class="btn">ترحيل القيد
            </button>
        </div>
    </form>
</div>
<script>(()=>{const 
    list=document.querySelector("[data-journal-lines]"),
    template=list.querySelector(".accounting-journal-row").cloneNode(true);
    document.querySelector("[data-add-line]").addEventListener("click",()=>{const 
    row=template.cloneNode(true);row.querySelectorAll("input").forEach(input=>input.value="");
    row.querySelectorAll("select").forEach(select=>select.selectedIndex=0);list.appendChild(row);});
    list.addEventListener("click",event=>{const 
    remove=event.target.closest(".accounting-remove-line");
    if(remove&&list.querySelectorAll(".accounting-journal-row").length>
    2)remove.closest(".accounting-journal-row").remove();});})();
</script>
