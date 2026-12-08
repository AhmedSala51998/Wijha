{{-- @preserve-markup --}}
<a class="{!! $view === $key ? 'active' : '' !!}" 
    href="{{ $siteContextService->url('/admin/accounting', [ 'view' => $key]) }}">{!! $label 
    !!}
</a>
