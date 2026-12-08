{{-- @preserve-markup --}}
<tr>
    <td>{{ $r['invoice_number'] }}
    </td>
    <td>{{ $r['issue_date'] }}
    </td>
    <td>{!! $r['service_kind'] === 'hotel' ? 'فندق' : 'طيران' !!}
    </td>
    <td>{{ $r['supplier_name'] ?? '—' }}
    </td>
    <td>{{ $r['commission_percent'] }}%
    </td>
    <td>{!! $travelBookingService->money($r['platform_commission_net']) !!}
    </td>
    <td>{!! $travelBookingService->money($r['platform_commission_vat']) !!}
    </td>
    <td>{!! $travelBookingService->money($r['supplier_payable_total']) !!}
    </td>
</tr>
