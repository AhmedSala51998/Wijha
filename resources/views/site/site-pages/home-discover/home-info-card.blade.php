{{-- @preserve-markup --}}
<article class="home-info-card">
    <span class="home-info-icon" aria-hidden="true">{{ $item[0] }}
    </span>
    <h3>{{ $en ? $item[2] : $item[1] }}
    </h3>
    <p>{{ $en ? $item[4] : $item[3] }}
    </p>
</article>
