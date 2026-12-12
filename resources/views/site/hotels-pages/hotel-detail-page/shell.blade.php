{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<link rel="stylesheet" href="/assets/hotels.css?v=hotel-photo-close-1">
<section class="shell section hotel-detail-page">
    <div class="hotel-detail-heading">
        <a class="hotel-back-link" href="/search?kind=hotel">← عودة للفنادق
        </a>
        <div class="hotel-title-line">
            <div>
                <h1>{{ $catalog->offer($o, 'title') }}
                </h1>
                <p>{{ $catalog->offer($o, 'city_to') . " · " . $p["country"] . " · " . $p["address"] }}
                </p>
            </div>{!! $p["stars"] ? '
            <span class="hotel-stars" 
                aria-label="' . (int) $p["stars"] . ' نجوم">' . str_repeat("★", (int) $p["stars"]) . "
            </span>" : "" !!}
        </div>
    </div>
    <div class="hotel-gallery{!! count($photos) === 1 ? ' hotel-gallery--single' : '' !!}">
