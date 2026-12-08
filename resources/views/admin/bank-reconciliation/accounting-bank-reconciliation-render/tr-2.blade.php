{{-- @preserve-markup --}}
<tr>
    <td>{{ $old['statement_date'] }}
    </td>
    <td>{{ $old['account_code'] . ' · ' . $old['account_name'] }}
    </td>
    <td>{{ $old['description'] . ' ' . ($old['reference'] ?? '') }}
    </td>
    <td>{!! $travelBookingService->money($old['signed_amount']) !!}
    </td>
    <td>{!! $old['matched_line_id'] ? 'مطابق لسطر #' . (int) $old['matched_line_id'] : 'غير مطابق' !!}
    </td>
</tr>
