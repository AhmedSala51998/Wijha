{{-- @preserve-markup --}}
@isset($sections['option'])
    @include('admin.accounting-controls.accounting-cost-center-options.option')
@endisset()
@foreach($sections['c-rows1'] ?? [] as $cSection1)
    @include('admin.accounting-controls.accounting-cost-center-options.option-2', $cSection1)
@endforeach()
