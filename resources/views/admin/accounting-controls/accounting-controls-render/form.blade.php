{{-- @preserve-markup --}}
<form method="post" action="{{ route('admin.action.accounting_control_bank_match', request()->query()) }}">
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <input type="hidden" name="action" value="accounting_control_bank_match">
    <input type="hidden" name="return_view" value="bank">
    <input type="hidden" name="statement_id" value="{!! (int) $s['id'] !!}">
    <select name="line_id" required>
