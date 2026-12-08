{{-- @preserve-markup --}}
<a class="admin-menu-link {!! $key === $active ? 'active' : '' !!}" 
    href="{{ isset($href) && $href ? $href : $siteContextService->url('/admin/'.str_replace('_', '-', $key)) }}">
    <span class="admin-menu-icon">{!! $adminIcon($icon) !!}
    </span>
    <span>{!! $title !!}
    </span>
</a>
