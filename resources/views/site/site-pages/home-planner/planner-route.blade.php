{{-- @preserve-markup --}}
<a class="planner-route" data-planner-route data-origin="{{ $route['from'] }}" 
    data-price="{{ $route['price'] }}" 
    href="{{ $siteContextService->url('/offer', [ 'slug' => $travelBookingService->publicOfferSlug((int) $route['offer']['id']), 'date' => 
    date('Y-m-d')]) }}">
    <span class="planner-route-cities">
        <small>{{ $route['from'] }} 
            <span aria-hidden="true">←
            </span>
        </small>
        <strong>{{ $route['to'] }}
        </strong>
    </span>
    <span class="planner-route-price">
        <small>{!! $plannerEn ? 'From / adult' : 'ابتداءً من / بالغ' !!}
        </small>
        <b>{!! $travelBookingService->money($route['price']) !!}
        </b>
    </span>
    <span aria-hidden="true">↗
    </span>
</a>
