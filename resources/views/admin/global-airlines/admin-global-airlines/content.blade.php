{{-- @preserve-markup --}}
<a 
    href="{{ $siteContextService->url("/admin/airlines", ["airline_q" => $query, 
    "airline_country" => $country, "airline_enabled" => $state, "airline_p" => $i]) }}" {!! $i === $page ? 
    'aria-current="page"' : "" !!}>{!! $i !!}
</a>
