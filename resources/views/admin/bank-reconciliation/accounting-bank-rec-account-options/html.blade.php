{{-- @preserve-markup --}}
@foreach($sections['a-rows1'] ?? [] as $aSection1)
    @include('admin.bank-reconciliation.accounting-bank-rec-account-options.option', $aSection1)
@endforeach()
