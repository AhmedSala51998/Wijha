{{-- @preserve-markup --}}
<div class="hero-slide{!! $i === 0 ? ' is-active' : '' !!}" 
    aria-hidden="{!! $i === 0 ? 'false' : 'true' !!}">
    <img class="hero-media" src="{{ $slide[4] }}" alt="" decoding="async" 
        loading="eager" {!! $i === 0 ? 'fetchpriority="high"' : '' !!}>
    <div class="shell hero-slide-inner">
        <div class="eyebrow">{{ $slide[0] }}
        </div>
        <h1>{{ $slide[1] }}
            <br>
            <em>{{ $slide[2] }}
            </em>
        </h1>
        <p>{{ $slide[3] }}
        </p>
        <a class="btn hero-slide-link" href="{{ ($slide[5] ?? '/search') }}" 
            tabindex="{!! $i === 0 ? '0' : '-1' !!}">{!! $heroEn ? 'Explore now' : 'استكشف الآن' !!} ←
        </a>
    </div>
</div>
