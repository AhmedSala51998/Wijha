{{-- @preserve-markup --}}
<details>
    <summary>رد مبلغ
    </summary>
    <form method="post" action="{{ route('admin.action.accounting_control_settlement', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_control_settlement">
        <input type="hidden" name="return_view" value="invoices">
        <input type="hidden" name="invoice_id" value="{!! $invoiceId !!}">
        <input type="hidden" name="settlement_mode" value="{!! $mode !!}">
        <input type="date" name="settlement_date" value="{!! date('Y-m-d') !!}" required>
        <input type="number" name="amount" min="0.01" step="0.01" placeholder="المبلغ" required>
        <select 
            name="cash_account_id" required>{!! $adminAccountingService->accountingCashAccountOptions() !!}
        </select>
        <input name="reference" maxlength="100" placeholder="مرجع اختياري">
        <button class="btn secondary">تسجيل الاسترداد
        </button>
    </form>
</details>
