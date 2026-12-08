{{-- @preserve-markup --}}
<section class="shell section hotel-search-page">
    <div class="hotel-page-heading">
        <div>
            <span class="eyebrow dark">{{ $bookingLifecycleService->text('travel.your_stay_with_wijha') }}
            </span>
            <h1>{{ $bookingLifecycleService->text('travel.hotels_and_stays_worth_the_trip') }}
            </h1>
            <p>{{ $bookingLifecycleService->
                text('travel.compare_stays_by_location_price_and_amenities_then_choose_the_right_room') }}
            </p>
        </div>
    </div>
    <form method="get" id="hotel-search-form" class="box hotel-filter hotel-query-panel" action="/search">
        <input type="hidden" name="kind" value="hotel">{!! $hotelsService->hotelSearchControls($input) !!}
    </form>
    @if($error)
        <div class="error">{{ $error }}
        </div>
    @endif()
    <div class="hotel-results-layout">
        <aside class="hotel-filter-sidebar">
            <form method="get" class="hotel-filter hotel-filter-form" action="/search">
                <input type="hidden" name="kind" value="hotel">
