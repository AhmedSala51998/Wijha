{{-- @preserve-markup --}}
<section class="shell section">
    <div class="eyebrow dark">{!! $bookingLifecycleService->text('travel.explore_your_options') !!}
    </div>
    <h1>{!! $bookingLifecycleService->text('travel.search_results') !!}
    </h1>
    <p 
        class="muted">{!! $resultTotal !!} {!! $bookingLifecycleService->text('travel.offers_demo_prices') 
        !!}
    </p>
    <form class="filters" method="get" id="results-filters" action="/search">
        <label class="filter-kind">{!! $bookingLifecycleService->text('travel.search_type') !!}
            <select name="kind" id="filter-kind">
                <option 
                    value="" {!! $kind === '' ? 'selected' : '' !!}>{!! 
                    $bookingLifecycleService->text('travel.all_offers') !!}
                </option>
                <option 
                    value="flight" {!! $kind === 'flight' ? 'selected' : '' !!}>{!! 
                    $bookingLifecycleService->text('travel.flights') !!}
                </option>
                <option 
                    value="hotel" {!! $kind === 'hotel' ? 'selected' : '' !!}>{!! 
                    $bookingLifecycleService->text('travel.hotels') !!}
                </option>
            </select>
        </label>
        <fieldset class="filter-fields" data-filter="all">
            <label>{!! $bookingLifecycleService->text('travel.destination') !!}
                <input name="to" placeholder="{!! $bookingLifecycleService->text('travel.any_city') !!}" 
                    value="{{ $to }}">
            </label>
        </fieldset>
        <fieldset class="filter-fields" data-filter="flight">
            <label>{!! $bookingLifecycleService->text('travel.from') !!}
                <input name="from" 
                    placeholder="{!! $bookingLifecycleService->text('travel.departure_city') !!}" 
                    value="{{ $from }}">
            </label>
            <label>{!! $bookingLifecycleService->text('travel.to') !!}
                <input name="to" 
                    placeholder="{!! $bookingLifecycleService->text('travel.arrival_city') !!}" 
                    value="{{ $to }}">
            </label>
            <label>{!! $bookingLifecycleService->text('travel.travel_date') !!}
                <input name="date" type="date" 
                    value="{{ $siteContextService->validDate($searchDate) ? $searchDate : '' }}">
            </label>
        </fieldset>
        <fieldset class="filter-fields" data-filter="hotel">
            <label>{!! $bookingLifecycleService->text('travel.city') !!}
                <input name="to" placeholder="{!! $bookingLifecycleService->text('travel.hotel_city') !!}" 
                    value="{{ $to }}">
            </label>
            <label>{!! $bookingLifecycleService->text('travel.check_in') !!}
                <input name="date" type="date" 
                    value="{{ $siteContextService->validDate($searchDate) ? $searchDate : '' }}">
            </label>
            <label>{!! $bookingLifecycleService->text('travel.check_out') !!}
                <input name="end" type="date" 
                    value="{{ $siteContextService->validDate($searchEnd) ? $searchEnd : '' }}">
            </label>
            <label>{!! $bookingLifecycleService->text('travel.guests') !!}
                <select name="guests">
