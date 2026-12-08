{{-- @preserve-markup --}}
@isset($sections['admin-filters'])
    {!! $sections['admin-filters']['value'] !!}
@endisset()
@isset($sections['admin-user-grid'])
    @include('admin.change-status.admin-render.admin-user-grid')
@endisset()
@foreach($sections['u-rows1'] ?? [] as $uSection1)
    @include('admin.change-status.admin-render.admin-user-card', $uSection1)
@endforeach()
@isset($sections['empty-2'])
    @include('admin.change-status.admin-render.empty-2', $sections['empty-2'])
@endisset()
