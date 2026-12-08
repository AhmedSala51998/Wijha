{{-- @preserve-markup --}}
@foreach($sections['label-rows1'] ?? [] as $labelSection1)
    @include('admin.accounting.accounting-type-options.option', $labelSection1)
@endforeach()
