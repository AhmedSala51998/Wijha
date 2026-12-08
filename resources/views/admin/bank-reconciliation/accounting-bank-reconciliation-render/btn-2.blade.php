{{-- @preserve-markup --}}
</div>
@if($draft)
    <form method="post" action="{{ route('admin.action.accounting_bankrec_unmatch', request()->query()) }}">
        <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
        <input type="hidden" name="action" value="accounting_bankrec_unmatch">
        <input type="hidden" name="return_view" value="bank">
        <input type="hidden" name="reconciliation_id" value="{!! $selected !!}">
        <input type="hidden" name="bank_line_id" value="{!! (int) $line['id'] !!}">
        <button class="btn secondary">فك المطابقة
        </button>
    </form>
@endif()
