{{-- @preserve-markup --}}
<tr>
    <td>{{ $v['supplier'] }}
    </td>
    <td>{{ $v['account_code'] . ' · ' . $v['account_name'] }}
    </td>
    <td>{!! $travelBookingService->money($v['balance']) !!}
    </td>
</tr>
