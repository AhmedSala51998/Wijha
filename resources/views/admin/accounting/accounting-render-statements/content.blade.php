{{-- @preserve-markup --}}
<a class="{!! $statement === $key ? 'active' : '' !!}" 
    href="{{ $siteContextService->url('/admin/accounting', [ 'view' => 'statements', 
    'statement' => $key, 'from' => $from, 'to' => $to]) }}">{!! $label !!}
</a>
