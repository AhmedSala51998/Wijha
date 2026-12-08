{{-- @preserve-markup --}}
@if($adminToolsService->adminCan($adminToolsService->adminTabPermission($target)))
    <a class="btn secondary" 
        href="/admin/{{ $target }}">{!! $adminToolsService->adminIcon($icon) !!}
        <span>{{ $label }}
        </span>
    </a>
@endif()
