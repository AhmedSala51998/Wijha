{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@if($hotelsReadyService->hotelsReady()){!! $hotelsPagesService->hotelCard($hotel) !!}
@else()
    <article class="hotel-card">
        <img src="{{ $hotel['image_url'] }}" alt="{{ $catalog->offer($hotel, 'title') }}">
        <div class="hotel-card-body">
            <h3>{{ $catalog->offer($hotel, 'title') }}
            </h3>
            <p>{{ $catalog->offer($hotel, 'city_to') }}
            </p>
            <span class="badge">عرض تجريبي
            </span>
        </div>
        <div class="hotel-card-price">
            <strong>{!! $travelBookingService->money($hotel['price']) !!}
            </strong>
            <a 
                href="{{ $siteContextService->url('/offer', [ 'slug' => $travelBookingService->publicOfferSlug((int) $hotel['id'])]) }}">عرض 
                الفندق
            </a>
        </div>
    </article>
@endif()
