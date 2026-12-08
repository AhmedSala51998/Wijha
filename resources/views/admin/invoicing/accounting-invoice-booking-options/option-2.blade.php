{{-- @preserve-markup --}}
@php($supplierName = trim((string) ($row['supplier_name'] ?? '')))
<option value="{!! (int) $row['id'] !!}"{!! $selected === (int) $row['id'] ? ' selected' : '' !!} 
    data-booking-name="{{ $row['contact_name'] }}" data-booking-title="{{ $row['title'] }}" 
    data-booking-kind="{{ $row['kind'] }}" 
    data-booking-supplier="{{ $row['supplier_name'] ?? '' }}"
    data-booking-reference="{{ $row['reference_code'] }}"
    data-booking-passenger="{{ $row['contact_name'] }}"
    data-booking-provider="{{ $supplierName }}"
    data-booking-price="{{ $travelBookingService->money($row['total']) }}"
    data-booking-total="{{ $row['total'] }}">{{ $row['reference_code'] . ' · ' . $row['contact_name'] . ' · ' .
    $row['title'] . ($supplierName !== '' ? ' · ' . ($row['kind'] === 'hotel' ? 'الفندق: ' : 'شركة الطيران: ') .
    $supplierName : '') . ' · ' . $travelBookingService->money($row['total']) }}
</option>
