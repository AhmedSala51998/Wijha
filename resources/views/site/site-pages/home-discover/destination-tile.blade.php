{{-- @preserve-markup --}}
<a href="{{ $siteContextService->url('/search', [ 'kind' => 'flight', 'to' => $city]) }}" 
    class="destination-tile">
    <img loading="lazy" src="https://images.unsplash.com/{{ $img }}?w=800&q=80" alt="">
    <span>
        <strong>{{ $en ? $name : $city }}
        </strong>
        <small>{!! $en ? 'Explore flights' : 'استكشف الرحلات' !!} ↗
        </small>
    </span>
</a>
