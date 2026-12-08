{{-- @preserve-markup --}}
<tr>
    <td>{{ $u['entry_date'] }}
    </td>
    <td>#{!! (int) $u['id'] !!} · {{ $u['description'] }}
    </td>
    <td>{!! $travelBookingService->money($u['debit']) !!}
    </td>
    <td>{!! $travelBookingService->money($u['credit']) !!}
    </td>
    <td>{!! $signed > 0 ? 'إيداع معلّق' : 'سحب معلّق' !!}
    </td>
</tr>
