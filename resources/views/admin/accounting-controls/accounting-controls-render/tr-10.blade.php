{{-- @preserve-markup --}}
<tr>
    <td>{{ $s['statement_date'] }}
    </td>
    <td>{{ $s['account_code'] . ' · ' . $s['account_name'] }}
    </td>
    <td>{{ $s['description'] . ' ' . ($s['reference'] ?? '') }}
    </td>
    <td>{!! $travelBookingService->money($s['signed_amount']) !!}
    </td>
    <td>
