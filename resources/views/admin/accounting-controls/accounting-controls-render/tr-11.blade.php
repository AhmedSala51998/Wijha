{{-- @preserve-markup --}}
<tr>
    <td>{!! $r['invoice_type'] === 'sales' ? 'مبيعات' : 'مشتريات' !!}
    </td>
    <td>{{ match ($r['tax_category']) {'standard' => 'قياسي','zero' => 'نسبة صفر','exempt' => 
        'معفى',default => $r['tax_category'],} }}
    </td>
    <td>{!! $travelBookingService->money($net) !!}
    </td>
    <td>{!! $travelBookingService->money($vat) !!}
    </td>
    <td>{!! $travelBookingService->money($net + $vat) !!}
    </td>
</tr>
