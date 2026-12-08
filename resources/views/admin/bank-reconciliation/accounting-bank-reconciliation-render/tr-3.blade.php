{{-- @preserve-markup --}}
<tr>
    <td>{{ $line['statement_date'] }}
    </td>
    <td>{{ $line['description'] . ' · ' . ($line['reference'] ?? '') }}
    </td>
    <td>{!! $travelBookingService->money($line['signed_amount']) !!}
    </td>
    <td>
