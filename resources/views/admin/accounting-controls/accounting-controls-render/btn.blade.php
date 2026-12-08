{{-- @preserve-markup --}}
<tr>
    <td>{{ $p['period_start'] }}
    </td>
    <td>{{ $p['period_end'] }}
    </td>
    <td>{!! $p['period_state'] === 'closed' ? 'مقفلة' : 'مفتوحة' !!}
    </td>
    <td>{{ $p['closed_by'] ?? '—' }}
    </td>
    <td>{!! $p['period_state'] === 'closed' ? '
        <form method="post" action="' . $siteContextService->url('/admin/actions/accounting-control-reopen') . '">
            <input type="hidden" name="csrf" 
                value="' . $siteContextService->h($siteContextService->csrf()) . ('">
            <input type="hidden" name="action" value="accounting_control_reopen">' . '
            <input type="hidden" name="return_view" value="controls">
            <input ' . 'type="hidden" name="period_id" value="') . (int) $p['id'] . '">
            <button class="btn secondary">إعادة فتح
            </button>
        </form>' : '—' !!}
    </td>
</tr>
