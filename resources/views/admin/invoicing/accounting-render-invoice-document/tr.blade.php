{{-- @preserve-markup --}}
<tr>
    <td>{!! $i + 1 !!}
    </td>
    <td>{{ $line['description'] }}
    </td>
    <td>{{ $line['quantity'] }}
    </td>
    <td>{!! $travelBookingService->money($line['unit_price']) !!}
    </td>
    <td>{!! $travelBookingService->money($line['net_amount']) !!}
    </td>
    <td>{{ $line['tax_rate'] }}%
    </td>
    <td>{!! $travelBookingService->money($line['vat_amount']) !!}
    </td>
    <td>{!! $travelBookingService->money($line['line_total']) !!}
    </td>
</tr>
