{{-- @preserve-markup --}}
<div class="flight-card-utilities">
    <form method="post" 
        action="/favorites" data-flight-favorite>{!! 
        $bookingLifecycleService->formToken($id) !!}
        <button type="submit" class="flight-utility{!! $saved ? ' is-saved' : '' !!}" 
            aria-pressed="{!! $saved ? 'true' : 'false' !!}" aria-label="{{ $favoriteLabel }}" 
            title="{{ $favoriteLabel }}">@include('site.travel-account.flight-card-utilities.svg')
        </button>
    </form>
    <a class="flight-utility{{ $alertCount > 0 ? ' is-alerted' : '' }}" 
        href="{{ $siteContextService->url('/alerts', [ 'offer_id' => $id, 'date' => $date]) 
        }}" aria-label="{{ $alertLabel }}{{ $alertCount > 0 ? ' · '.$alertCount : '' }}" 
        title="{{ $alertCount > 0 ? $bookingLifecycleService->serviceText('لديك تنبيه سعر محفوظ لهذه الرحلة', 'Price alert saved for this flight') : $alertLabel }}">
        @include('site.travel-account.flight-card-utilities.svg-2')
        @if($alertCount > 0)
            <span class="flight-alert-count" dir="ltr" aria-hidden="true">+{{ $alertCount }}</span>
        @endif
    </a>
</div>
