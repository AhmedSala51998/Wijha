{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/flights.css?v=4">{!! "\n" !!}
<section class="flight-search-page" data-plan="{{ $planToken }}" data-step="{!! $step !!}"
    data-results-url="{{ route('site.flight_results') }}" 
    data-refresh-url="{{ route('site.search', array_merge($input->query(), ['kind' => 'flight', 'refresh_flights' => 1])) }}"
    data-panels-url="{{ route('site.flight_panels') }}"
    data-focused-flight="{!! (int) ($input->query('focus') ?? 0) !!}">{!! "\n " !!}
    <div class="flight-search-bar">
        <form class="shell" method="get" id="flight-route-form" action="/search">
            <input type="hidden" name="kind" value="flight">
            @if(!empty($plan["change_booking"]))
                <input type="hidden" name="change_booking" value="{!! (int) $plan["change_booking"] !!}">
            @endif()
