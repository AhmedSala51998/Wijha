{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<a class="btn secondary" 
    href="{{ $siteContextService->url('/hotel-review', ['id' => $id]) }}">{!! $bookingLifecycleService->text('travel.review_stay') !!}
</a>
