{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<a class="btn secondary" 
    href="{{ $siteContextService->url('/seats', ['id' => $id]) }}">{!! $bookingLifecycleService->text('travel.choose_seats') !!}
</a>
