{{-- @preserve-markup --}}
<article class="box">
    <h2>{!! $bookingLifecycleService->text('travel.points_balance') !!}: {!! (int) (array_values($q->first(null, []))[0] ?? false) !!}
    </h2>
    <p>{!! 
        $bookingLifecycleService->
        text('travel.demo_points_earning_and_redemption_rates_are_configured_by_the_administrator') !!}
    </p>
</article>
