{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<article class="hotel-card">
    <a href="{{ route('site.offer', $params, false) }}">
        <img loading="lazy" src="{{ $o["image_url"] }}" alt="{{ $catalog->offer($o, 'title') }}">
    </a>
    <div class="hotel-card-body">{!! $p["sample_listing"] ? '
        <span class="badge">عرض تجريبي
        </span>' : "" !!}
        <h2>{{ $catalog->offer($o, 'title') }}
        </h2>
        <p>{{ $catalog->offer($o, 'city_to') . " · " . $p["country"] }}
        </p>{!! $p["stars"] ? '
        <span class="hotel-stars">' . str_repeat("★", (int) $p["stars"]) . "
        </span>" : "" !!}
        <p class="muted">{{ $p["address"] ?: $catalog->offer($o, 'description') }}
        </p>
        <div class="hotel-tags">
