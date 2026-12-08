{{-- @preserve-markup --}}
<tr>
    <td>{{ $s['account_code'] . ' · ' . $s['account_name'] }}
    </td>
    <td>{{ $s['period_start'] . ' إلى ' . $s['period_end'] }}
    </td>
    <td>{!! $travelBookingService->money($s['closing_balance']) !!}
    </td>
    <td>{!! $s['reconciliation_status'] === 'completed' ? '
        <span class="bankrec-pill done">مكتملة
        </span>' : '
        <span class="bankrec-pill pending">مسودة
        </span>' !!}
    </td>
    <td>{!! $diff === null ? '—' : $travelBookingService->money($diff) !!}
    </td>
    <td>
        <a class="text-link" 
            href="{{ $siteContextService->url('/admin/accounting', [ 'view' => 'bank', 
            'reconciliation_id' => (int) $s['id']]) }}">فتح التسوية
        </a>
    </td>
</tr>
