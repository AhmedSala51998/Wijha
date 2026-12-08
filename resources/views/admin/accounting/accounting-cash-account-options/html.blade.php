{{-- @preserve-markup --}}
@isset($sections['option'])
    @include('admin.accounting.accounting-cash-account-options.option')
@endisset()
@foreach($sections['account-rows1'] ?? [] as $accountSection1)
    @include('admin.accounting.accounting-cash-account-options.option-2', $accountSection1)
@endforeach()
