{{-- @preserve-markup --}}
@foreach($sections['row-rows1'] ?? [] as $rowSection1)
    @include('admin.invoicing.accounting-open-invoice-options.option', $rowSection1)
@endforeach()
