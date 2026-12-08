{{-- @preserve-markup --}}
@isset($sections['content'])
    {!! $sections['content']['value'] !!}
@endisset()
@isset($sections['form'])
    @include('admin.accounting-controls.accounting-controls-render.form', $sections['form'])
@endisset()
@foreach($sections['m-rows1'] ?? [] as $mSection1)
    @include('admin.accounting-controls.accounting-controls-render.option', $mSection1)
@endforeach()
@isset($sections['btn-2'])
    @include('admin.accounting-controls.accounting-controls-render.btn-2')
@endisset()
