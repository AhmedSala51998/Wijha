{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<a class="btn secondary" 
    href="{{ $siteContextService->url('/booking-change', ['id' => $id]) }}">{!! 
    $bookingLifecycleService->text('travel.change_route_or_airline') !!}
</a>
