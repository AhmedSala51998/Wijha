{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<article class="result">
    <img src="{{ $o['image_url'] }}" alt="{{ $catalog->offer($o, 'title') }}">
    <div>
        <span 
            class="badge">{!! $bookingLifecycleService->serviceText($o['kind'] === 'flight' ? 'طيران' : 
            'إقامة', $o['kind'] === 'flight' ? 'Flight' : 'Stay') !!}
        </span>
        <h2>{{ $catalog->offer($o, 'title') }}
        </h2>
        <p class="muted">{{ $catalog->offer($o, 'description') }}
        </p>{!! $travelBookingService->seatBadge($o, $searchDate) !!}
    </div>
    <div class="result-end">
        <small>{!! $bookingLifecycleService->serviceText($o['kind'] === 'hotel' ? 'لليلة' : 'للمسافر', 
            $o['kind'] === 'hotel' ? 'per night' : 'per traveler') !!}
        </small>
        <strong>{!! $travelBookingService->money($o['kind'] === 'flight' ? 
            $travelBookingService->demoFlightPrice($o, $searchDate) : $o['price']) !!}
        </strong>
        <a class="btn secondary" 
            href="{{ $siteContextService->url('/offer', [ 'slug' => $travelBookingService->publicOfferSlug((int) $o['id']), 'date' => 
            $searchDate, 'end' => $searchEnd, 'guests' => $searchGuests]) }}">{!! 
            $bookingLifecycleService->text('travel.details') !!}
        </a>
    </div>
</article>
