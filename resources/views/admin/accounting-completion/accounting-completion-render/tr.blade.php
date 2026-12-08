{{-- @preserve-markup --}}
<tr>
    <td>{{ $r['opening_date'] }}
    </td>
    <td>{!! $r['party_type'] === 'customer' ? 'عميل' : 'مورد' !!}
    </td>
    <td>{{ $r['party_name'] }}
    </td>
    <td>{!! $travelBookingService->money($r['amount']) !!}
    </td>
    <td>{!! $r['booking_id'] ? '#' . (int) $r['booking_id'] : '—' !!}
    </td>
    <td>{{ $r['description'] }}
    </td>
    <td>#{!! (int) $r['entry_number'] !!}
    </td>
</tr>
