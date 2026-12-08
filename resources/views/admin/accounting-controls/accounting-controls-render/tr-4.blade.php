{{-- @preserve-markup --}}
<tr>
    <td>
        <a 
            href="{{ $siteContextService->url('/admin/accounting', [ 'view' => 'invoices', 
            'invoice_id' => (int) $i['id']]) }}">{{ $i['invoice_number'] }}
        </a>
    </td>
    <td>{{ $i['counterparty_name'] }}
    </td>
    <td>{!! $i['invoice_type'] === 'sales' ? 'عميل' : 'مورد' !!}
    </td>
    <td>{{ $i['due_date'] }}
    </td>
    <td>{!! $travelBookingService->money((float) $i['grand_total'] + (float) $i['adjustment_total']) !!}
    </td>
    <td>{!! $travelBookingService->money($i['settled']) !!}
    </td>
    <td>{!! $travelBookingService->money($balance) !!}
    </td>
    <td>{!! $aging !!}
    </td>
    <td>{!! $settleAction !!}
    </td>
    <td>{!! $balance !== 0.0 ? $accountingMiniAdjustmentForm((int) $i['id']) : '—' !!}
    </td>
</tr>
