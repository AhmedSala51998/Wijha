{{-- @preserve-markup --}}
@isset($sections['option'])
    @include('admin.invoicing.accounting-invoice-account-options.option')
@endisset()
@foreach($sections['a-rows1'] ?? [] as $aSection1)
    @include('admin.invoicing.accounting-invoice-account-options.option-2', $aSection1)
@endforeach()
