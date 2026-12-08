{{-- @preserve-markup --}}
{!! $accountUiService->accountShellOpen($bookingLifecycleService->text('travel.your_profile'), 'account') 
    !!}
<div class="account-welcome box">
    <div>
        <h2>{!! $bookingLifecycleService->text('travel.welcome') !!}{{ $u['name'] }}
        </h2>
        <p>{!! 
            $bookingLifecycleService->
            text('travel.review_your_details_plan_your_next_trip_and_manage_your_bookings') !!}
        </p>
    </div>
    <a class="btn" href="/search">{!! $bookingLifecycleService->text('travel.explore_offers') !!}
    </a>
</div>
<div class="account-stat-grid">
