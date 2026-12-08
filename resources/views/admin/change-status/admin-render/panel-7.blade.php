{{-- @preserve-markup --}}
@isset($sections['admin-filters'])
    {!! $sections['admin-filters']['value'] !!}
@endisset()
@isset($sections['list'])
    @include('admin.change-status.admin-render.list')
@endisset()
@foreach($sections['b-rows1'] ?? [] as $bSection1)
    @include('admin.change-status.admin-render.result', $bSection1)
@endforeach()
@isset($sections['empty'])
    @include('admin.change-status.admin-render.empty', $sections['empty'])
@endisset()
