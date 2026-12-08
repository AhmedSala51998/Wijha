{{-- @preserve-markup --}}
@isset($sections['option'])
    @include('admin.invoicing.accounting-invoice-booking-options.option')
@endisset()
@foreach($sections['row-rows1'] ?? [] as $rowSection1)
    @include('admin.invoicing.accounting-invoice-booking-options.option-2', $rowSection1)
@endforeach()
