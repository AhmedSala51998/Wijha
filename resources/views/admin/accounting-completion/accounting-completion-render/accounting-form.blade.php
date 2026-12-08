{{-- @preserve-markup --}}
<tr>
    <td>{{ substr($r['period_month'], 0, 7) }}
    </td>
    <td>{{ $r['payment_date'] }}
    </td>
    <td>{!! $travelBookingService->money($r['total_amount']) !!}
    </td>
    <td>{!! $travelBookingService->money($r['paid']) !!}
    </td>
    <td>{!! $travelBookingService->money($remaining) !!}
    </td>
    <td>
        @if($remaining > 0.005)
            <form method="post" class="accounting-form" action="{{ route('admin.action.accounting_completion_payroll_payment', request()->query()) }}">
                <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                <input type="hidden" name="action" value="accounting_completion_payroll_payment">
                <input type="hidden" name="return_view" value="payroll">
                <input type="hidden" name="payroll_run_id" value="{!! (int) $r['id'] !!}">
                <input type="date" name="settlement_date" value="{!! date('Y-m-d') !!}" required>
                <input type="number" name="amount" min="0.01" max="{{ $remaining }}" step="0.01" 
                    value="{{ $remaining }}" required>
                <select 
                    name="cash_account_id" required>{!! 
                    $adminAccountingService->accountingCashAccountOptions() !!}
                </select>
                <button class="btn secondary">تسجيل السداد
                </button>
            </form>
        @else()مكتمل
        @endif()
    </td>
    <td>#{!! (int) $r['entry_id'] !!}
    </td>
</tr>
