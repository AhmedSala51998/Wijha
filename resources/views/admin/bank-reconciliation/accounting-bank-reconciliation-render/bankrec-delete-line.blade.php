{{-- @preserve-markup --}}
<form method="post" class="bankrec-delete-line" action="{{ route('admin.action.accounting_bankrec_delete_line', request()->query()) }}">
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <input type="hidden" name="action" value="accounting_bankrec_delete_line">
    <input type="hidden" name="return_view" value="bank">
    <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
    <input type="hidden" name="bank_line_id" value="{!! (int) $line['id'] !!}">
    <button class="btn secondary">حذف الحركة
    </button>
</form>
<details class="bankrec-match-details">
    <summary>مطابقة مع دفتر الأستاذ
    </summary>
    <form method="post" action="{{ route('admin.action.accounting_bankrec_match', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_bankrec_match">
        <input type="hidden" name="return_view" value="bank">
        <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
        <input type="hidden" name="bank_line_id" value="{!! (int) $line['id'] !!}">
        <label>اختر سطرًا أو أكثر؛ يجب أن يساوي مجموعها {!! 
            $travelBookingService->money($line['signed_amount']) !!} ر.س
            <select name="line_ids[]" multiple size="5" required>
