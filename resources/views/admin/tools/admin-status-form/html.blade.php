{{-- @preserve-markup --}}
@isset($sections['status-form'])
    @include('admin.tools.admin-status-form.status-form', $sections['status-form'])
@endisset()
@foreach($sections['status-rows1'] ?? [] as $statusSection1)
    @include('admin.tools.admin-status-form.option', $statusSection1)
@endforeach()
