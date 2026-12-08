{{-- @preserve-markup --}}
<a class="promo-tile" href="{{ $siteContextService->url('/search', [ 'kind' => $promo[4]]) }}" 
    style="--tile:url('https://images.unsplash.com/{{ $promo[5] }}?w=1100&q=80')">
    <span>{!! $en ? 'EXPLORE WIJHA' : 'اكتشف مع وجهة' !!}
    </span>
    <h3>{{ $en ? $promo[1] : $promo[0] }}
    </h3>
    <p>{{ $en ? $promo[3] : $promo[2] }}
    </p>
    <b>{!! $en ? 'Explore offers' : 'تصفح العروض' !!} ↗
    </b>
</a>
