{{-- @preserve-markup --}}
<a href="{{ $siteContextService->url($path, $query) }}"{!! $number === $current ? ' 
    aria-current="page"' : '' !!}>{!! $number !!}
</a>
