{{-- @preserve-markup --}}
@foreach($sections['account-rows1'] ?? [] as $accountSection1)
    @include('admin.accounting.accounting-account-options.option', $accountSection1)
@endforeach()
