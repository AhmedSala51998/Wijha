{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<a class="booking-action-button booking-support-link" href="{{ $siteContextService->url('/support', ['booking' => $id]) }}">
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path 
            d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5h-6l-5.5 
            4v-4.2A2.5 2.5 0 0 1 4 13.5v-8Z"/>
        <path d="M8 8h8M8 11.5h5"/>
    </svg>
    <span>{!! $bookingLifecycleService->text('travel.contact_support_about_this_booking') !!}
    </span>
    <span class="booking-action-arrow" aria-hidden="true">↗
    </span>
</a>
