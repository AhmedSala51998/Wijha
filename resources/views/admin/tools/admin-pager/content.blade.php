{{-- @preserve-markup --}}
<a href="{{ $siteContextService->url($path, $query) }}"{!! $number === $page ? ' 
    aria-current="page"' : '' !!}>{!! $number !!}
</a>
