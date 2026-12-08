{{-- @preserve-markup --}}
<tr>
    <td>{{ $c['customer'] }}
    </td>
    <td>{{ $c['account_code'] . ' · ' . $c['account_name'] }}
    </td>
    <td>{!! $travelBookingService->money($c['balance']) !!}
    </td>
</tr>
