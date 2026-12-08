{{-- @preserve-markup --}}
@foreach($sections['c-rows1'] ?? [] as $cSection1)
    @include('admin.accounting-controls.accounting-currency-options.option', $cSection1)
@endforeach()
