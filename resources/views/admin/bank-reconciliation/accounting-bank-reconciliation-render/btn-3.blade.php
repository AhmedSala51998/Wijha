{{-- @preserve-markup --}}
</select>
<button class="btn secondary">تحقق وطابق المحدد
</button>
</label>
</form>
</details>
<details class="bankrec-adjust-details">
    <summary>تسجيل رسوم / إيراد بنكي بقيد
    </summary>
    <form method="post" action="{{ route('admin.action.accounting_bankrec_adjust', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_bankrec_adjust">
        <input type="hidden" name="return_view" value="bank">
        <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
        <input type="hidden" name="bank_line_id" value="{!! (int) $line['id'] !!}">
        <label>الحساب المقابل
            <select name="offset_account_id" required>
                <option value="">اختر حساب المصروف أو الإيراد
                </option>{!! $accountingBankRecAccountOptions((int) $rec['account_id']) !!}
            </select>
        </label>
        <label>البيان
            <input name="adjustment_description" maxlength="250" 
                value="{{ $line['description'] }}" required>
        </label>
        <button class="btn secondary">أنشئ القيد وطابقه
        </button>
    </form>
</details>
