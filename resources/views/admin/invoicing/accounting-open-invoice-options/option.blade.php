{{-- @preserve-markup --}}
<option value="{!! (int) $row['id'] !!}" 
    data-party="{{ $row['counterparty_name'] }}">{{ $row['invoice_number'] . ' · ' . 
    $row['counterparty_name'] . ' · متبقي ' . $travelBookingService->money($row['balance']) }}
</option>
