{{-- @preserve-markup --}}
@if($isAdmin)
    @include('admin.errors.request')
@else()
    @include('site.errors.request')
@endif()
