{{-- @preserve-markup --}}
<tr>
    <td>{{ $invoice['invoice_number'] }}
    </td>
    <td>{!! $invoice['invoice_type'] === 'sales' ? 'مبيعات' : 'مشتريات' !!}
    </td>
    <td>{{ $invoice['issue_date'] }}
    </td>
    <td>{{ $invoice['counterparty_name'] }}
    </td>
    <td>{{ trim((string) ($invoice['supplier_name'] ?? '')) !== '' ? $invoice['supplier_name'] : '—' }}
    </td>
    <td>{!! $travelBookingService->money($invoice['net_total']) !!}
    </td>
    <td>{!! $travelBookingService->money($invoice['vat_total']) !!}
    </td>
    <td>{!! $travelBookingService->money($invoice['grand_total']) !!}
    </td>
    <td>
        <a class="text-link" 
            href="/admin/accounting?view=invoices&invoice_slug={{ $invoice['public_slug'] }}">عرض / 
            طباعة
        </a>
    </td>
</tr>
