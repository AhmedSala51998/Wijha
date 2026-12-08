{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<article class="box">
    <h2>{{ $catalog->offer($o, 'title') }}
    </h2>
    <p>{!! $travelBookingService->money($o["price"]) !!}
    </p>
    <a class="btn" 
        href="{{ $siteContextService->url('/offer', ['slug' => $travelBookingService->publicOfferSlug((int) $o['id'])]) }}">{!! $bookingLifecycleService->text('travel.view') !!}
    </a>{!! $travelAccountService->offerActions((int) $o["id"]) !!}
</article>
