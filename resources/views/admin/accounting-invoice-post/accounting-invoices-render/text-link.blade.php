{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr>
    <td>{{ $booking['reference_code'] }}
    </td>
    <td>{!! $booking['kind'] === 'hotel' ? 'فندق' : 'طيران' !!}
    </td>
    <td>{{ $booking['contact_name'] }}
    </td>
    <td>{{ $catalog->offer($booking, 'title', false) }}
    </td>
    <td>{{ trim((string) ($booking['supplier_name'] ?? '')) !== '' ? $booking['supplier_name'] : '—' }}
    </td>
    <td>{!! $travelBookingService->money($booking['total']) !!}
    </td>
    <td>{!! in_array($booking['status'], ['paid', 'paid_demo'], true) ? 'مدفوع' : 'بانتظار الدفع' !!}
    </td>
    <td>
        <a class="text-link" 
            href="{{ $siteContextService->url('/admin/accounting', [ 'view' => 'invoices', 
            'booking_id' => (int) $booking['id']]) }}">إصدار الفاتورة
        </a>
    </td>
</tr>
