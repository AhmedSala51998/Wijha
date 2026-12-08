{{-- @preserve-markup --}}
@foreach($sections['line-rows1'] ?? [] as $lineSection1)
    @include('admin.accounting.accounting-render-ledger.tr', $lineSection1)
@endforeach()
@isset($sections['accounting-closing'])
    @include('admin.accounting.accounting-render-ledger.accounting-closing', $sections['accounting-closing'])
@endisset()
