{{-- @preserve-markup --}}
@isset($sections['box-10'])
    @include('admin.accounting-controls.accounting-controls-render.box-10', $sections['box-10'])
@endisset()
@foreach($sections['r-rows1'] ?? [] as $rSection1)
    @isset($rSection1['tr-11'])
        @include('admin.accounting-controls.accounting-controls-render.tr-11', $rSection1['tr-11'])
    @endisset()
@endforeach()
