{{-- @preserve-markup --}}
<details>
    <summary>إشعار
    </summary>
    <form method="post" action="{{ route('admin.action.accounting_control_adjustment', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_adjustment">
        <input type="hidden" name="return_view" value="invoices">
        <input type="hidden" name="invoice_id" value="{!! $invoiceId !!}">
        <input type="date" name="adjustment_date" value="{!! date('Y-m-d') !!}" required>
        <select name="adjustment_type">
            <option value="credit">دائن
            </option>
            <option value="debit">مدين
            </option>
        </select>
        <input type="number" name="net_amount" min="0" step="0.01" placeholder="الصافي" required>
        <input type="number" name="vat_amount" min="0" step="0.01" placeholder="الضريبة" required>
        <input name="reason" maxlength="250" placeholder="السبب" required>
        <button class="btn secondary">ترحيل
        </button>
    </form>
</details>
