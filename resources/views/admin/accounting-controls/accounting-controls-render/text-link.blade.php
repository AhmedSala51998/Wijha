{{-- @preserve-markup --}}
<tr>
    <td>{{ $a['adjustment_number'] }}
    </td>
    <td>{!! $a['adjustment_type'] === 'credit' ? 'دائن' : 'مدين' !!}
    </td>
    <td>{{ $a['invoice_number'] }}
    </td>
    <td>{{ $a['counterparty_name'] }}
    </td>
    <td>{{ $a['adjustment_date'] }}
    </td>
    <td>{!! $travelBookingService->money($a['total_amount']) !!}
    </td>
    <td>
        <a class="text-link" 
            href="{{ $siteContextService->url('/admin/accounting', [ 'view' => 'invoices', 
            'adjustment_id' => (int) $a['id']]) }}">عرض / طباعة
        </a>
    </td>
</tr>
