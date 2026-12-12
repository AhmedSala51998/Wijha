{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<article class="hotel-card">
    <a class="hotel-card-media" href="{{ route('site.offer', $params, false) }}" aria-label="{{ $catalog->offer($o, 'title') }}">
        <img loading="lazy" src="{{ $o["image_url"] }}" alt="{{ $catalog->offer($o, 'title') }}">
    </a>
    <div class="hotel-card-body">
        <div class="hotel-card-topline">
            @if($p['sample_listing'])
                <span class="hotel-demo-badge">عرض تجريبي</span>
            @endif
            @if((int) $p['stars'] > 0)
                <span class="hotel-stars" role="img" aria-label="{{ (int) $p['stars'] }} stars">
                    {!! str_repeat('★', min(5, (int) $p['stars'])) !!}
                </span>
            @endif
        </div>
        <h2>{{ $catalog->offer($o, 'title') }}
        </h2>
        <p class="hotel-card-location">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M19 10.2c0 5.1-7 11.3-7 11.3S5 15.3 5 10.2a7 7 0 1 1 14 0Z" stroke="currentColor" stroke-width="1.7"/>
                <circle cx="12" cy="10" r="2.3" stroke="currentColor" stroke-width="1.7"/>
            </svg>
            <span>{{ $catalog->offer($o, 'city_to') . " · " . $p["country"] }}</span>
        </p>
        <p class="muted hotel-card-description">{{ $p["address"] ?: $catalog->offer($o, 'description') }}
        </p>
        <div class="hotel-tags">
