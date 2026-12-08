{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@inject('siteContextService', 'App\Services\SiteContextService')
<a class="admin-dashboard-booking" href="{{ $siteContextService->url('/admin/bookings', ['detail' => (int) $booking['id']]) }}">
    <span 
        class="admin-dashboard-booking-icon">{!! $adminToolsService->adminIcon($booking["kind"] === "hotel" 
        ? "hotel" : "plane") !!}
    </span>
    <span class="admin-dashboard-booking-main">
        <strong>{{ $booking["contact_name"] ?: $booking["contact_email"] }}
        </strong>
        <small>{{ $booking["reference_code"] }} · {{ $catalog->offer($booking, 'title', false) }}
        </small>
    </span>
    <span class="admin-dashboard-booking-status {{ $statusClass }}">{{ $status }}
    </span>
    <strong class="admin-dashboard-booking-total">{!! $travelBookingService->money($booking["total"]) !!}
    </strong>
    <time>{{ $booking["created_at"] }}
    </time>
</a>
