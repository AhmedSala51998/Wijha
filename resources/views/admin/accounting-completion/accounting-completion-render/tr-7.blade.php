{{-- @preserve-markup --}}
<tr>
    <td>{{ $e['employee_name'] }}
    </td>
    <td>{{ $e['employee_reference'] ?? '—' }}
    </td>
    <td>{!! $travelBookingService->money($e['monthly_salary']) !!}
    </td>
    <td>{!! (int) $e['active'] ? 'نشط' : 'موقوف' !!}
    </td>
</tr>
