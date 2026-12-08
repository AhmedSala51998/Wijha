{{-- @preserve-markup --}}
<div class="flight-controls" data-flight-controls>{!! "\n " !!}
    <div class="wijha-search-signature">
        <span>✦
        </span> رحلتك تبدأ من وجهة 
        <small>اختر مسارك، ودع الباقي علينا
        </small>
    </div>{!! "\n " !!}
    <div class="flight-trip-options">
        <label>
            <input type="radio" class="trip-choice" name="trip" 
                value="oneway" {!! $trip === 'oneway' ? 'checked' : '' !!}> ذهاب فقط
        </label>
        <label>
            <input type="radio" class="trip-choice" name="trip" 
                value="return" {!! $trip === 'return' ? 'checked' : '' !!}> ذهاب وعودة
        </label>
        <label>
            <input type="radio" class="trip-choice" name="trip" 
                value="multi" {!! $trip === 'multi' ? 'checked' : '' !!}> وجهات متعددة
        </label>
        <label class="flight-direct-check">
            <input type="checkbox" name="direct" 
                value="1" {!! !empty($controlInput['direct']) ? 'checked' : '' !!}> رحلات مباشرة فقط
        </label>
        <label>
            <input type="checkbox" name="baggage" 
                value="1" {!! !empty($controlInput['baggage']) ? 'checked' : '' !!}> أمتعة السفر
        </label>
    </div>{!! "\n " !!}
    <div class="flight-search-form">{!! "\n  " !!}
        <label class="route-input" 
            title="{{ $bookingLifecycleService->text('travel.departure_city') }}">{!! 
            $flightsService->flightIcon('takeoff') !!}
            <input name="from" value="{{ $controlInput['from'] ?? '' }}" 
                placeholder="{{ $bookingLifecycleService->text('travel.from_city_or_airport') }}" 
                autocomplete="off" 
                aria-label="{{ $bookingLifecycleService->text('travel.departure_city') }}">
            <button class="route-swap" type="button" 
                aria-label="{{ $bookingLifecycleService->text('travel.swap_cities') }}">⇄
            </button>
        </label>{!! "\n  " !!}
        <label class="route-input">{!! $flightsService->flightIcon('landing') !!}
            <input name="to" value="{{ $controlInput['to'] ?? '' }}" 
                placeholder="{{ $bookingLifecycleService->text('travel.to_city_or_airport') }}" 
                autocomplete="off" aria-label="{{ $bookingLifecycleService->text('travel.arrival_city') }}">
        </label>{!! "\n  " !!}
        <label class="route-date">{!! $flightsService->flightIcon('calendar') !!}
            <input name="date" type="date" min="{!! date('Y-m-d') !!}" 
                value="{{ $controlInput['date'] ?? date('Y-m-d') }}" required aria-label="تاريخ المغادرة">
        </label>{!! "\n  " !!}
        <label 
            class="route-date" data-return-field {!! $trip === 'return' ? '' : 'hidden' !!}>{!! 
            $flightsService->flightIcon('calendar') !!}
            <input name="return_date" type="date" min="{!! date('Y-m-d') !!}" 
                value="{{ $controlInput['return_date'] ?? '' }}" 
                aria-label="تاريخ العودة" {!! $trip === 'return' ? 'required' : 'disabled' !!}>
        </label>{!! "\n  " !!}
        <button type="button" 
            class="add-return" data-add-return {!! $trip === 'oneway' ? '' : 'hidden' !!}>إضافة العودة
        </button>{!! "\n  " !!}
        <div class="traveler-control">
            <button class="traveler-trigger" type="button" aria-expanded="false">مسافر واحد، السياحية ⌄
            </button>
            <div class="traveler-popover" role="dialog" aria-label="المسافرون ودرجة السفر" hidden>
                <h3>المسافرون
                </h3>
