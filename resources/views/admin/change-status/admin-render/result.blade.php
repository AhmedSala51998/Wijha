{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@inject('siteContextService', 'App\Services\SiteContextService')
<article class="result compact">
    <div>
        <span class="badge">{{ $b["reference_code"] }}
        </span>
        <h2>{{ $catalog->offer($b, 'title', false) }}
        </h2>
        <p>{{ $b["contact_name"] . " · " . $b["contact_email"] . " · " . $b["contact_phone"] }}
        </p>
        <p>{{ $b["travel_date"] }} · {{ $adminToolsService->adminStatus($b["status"]) }}
        </p>{!! $flightPlansService->bookedFlightSummary($b, true) !!}{!! 
            $hotelsService->bookedHotelSummary($b, true) !!}
        <a class="text-link" 
            href="{{ $siteContextService->url('/admin/bookings', ['detail' => (int) $b['id']]) }}">تفاصيل الطلب والركاب
        </a>
    </div>
    <div class="result-end">
        <strong>{!! $travelBookingService->money($b["total"]) !!}
        </strong>
        @if($adminToolsService->adminCan("booking")){!! $adminToolsService->adminStatusForm($b) !!}
        @endif()
    </div>
</article>
