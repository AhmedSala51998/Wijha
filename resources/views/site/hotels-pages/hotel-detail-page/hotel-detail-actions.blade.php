{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
</div>
<div 
    class="hotel-detail-actions">{!! $travelAccountService->offerActions((int) $o["id"], null, $stay ? $hotelsService->hotelQueryStay($stay) : []) !!}{!! 
    $travelHotelsService->hotelReviewsHtml((int) $o["id"]) !!}
    @if($stay)
        <a class="btn secondary" 
            href="{{ $siteContextService->url("/mixed-hotel", array_merge(["slug" => $travelBookingService->publicOfferSlug((int) $o["id"])], 
            $hotelsService->hotelQueryStay($stay))) }}">{!! 
            $bookingLifecycleService->text('travel.choose_different_room_types') !!}
        </a>
    @endif()
</div>{!! $hotelLocationPanel($o, $p) !!}
<div class="hotel-overview">
    <div class="hotel-description">
        <span class="eyebrow dark">عن الإقامة
        </span>
        <p>{{ $catalog->offer($o, 'description') }}
        </p>
    </div>
    <div class="hotel-tags">
