{{-- @preserve-markup --}}
<tr>
    <td>{{ $line['entry_date'] }}
    </td>
    <td>#{!! (int) $line['id'] !!}
    </td>
    <td>{{ $line['description'] }}{!! $line['line_description'] ? '
        <small>' . $siteContextService->h($line['line_description']) . '
        </small>' : '' !!} 
        <small>{{ $accountingSourceLabel($line['source_type']) }}
        </small>
    </td>
    <td>{!! (float) $line['debit'] ? $travelBookingService->money($line['debit']) : '—' !!}
    </td>
    <td>{!! (float) $line['credit'] ? $travelBookingService->money($line['credit']) : '—' !!}
    </td>
    <td>{!! $travelBookingService->money($running) !!}
    </td>
</tr>
