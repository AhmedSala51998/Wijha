{{-- @preserve-markup --}}
<section class="shell section flight-checkout-page">
    <div class="flight-checkout-heading">
        <span class="eyebrow dark">{!! $bookingLifecycleService->text('travel.step_1_of_2') !!}
        </span>
        <h1>{!! $bookingLifecycleService->text('travel.booking_details') !!}
        </h1>
        <p>{!! 
            $bookingLifecycleService->
            text('travel.enter_traveler_details_and_review_your_trip_before_continuing') !!}
        </p>
    </div>
    <div class="checkout-grid">
        <form class="box flight-checkout-form" method="post" action="/create">
            <input type="hidden" name="booking_kind" value="flight">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="offer_id" value="{!! $o['id'] !!}">
            <input type="hidden" name="fare" value="{{ $selectedFare }}">
            <input type="hidden" name="flight_plan" value="{{ $flightPlanToken }}">
            <h2>بيانات التواصل
            </h2>
            @if($errors)
                <div class="error" role="alert">{{ implode(' • ', $errors) }}
                </div>
            @endif()
            <div class="form-grid">
                <label>الاسم الكامل
                    <input required maxlength="150" name="contact_name" autocomplete="name" 
                        value="{{ $old['contact_name'] ?? '' }}">
                </label>
                <label>البريد الإلكتروني
                    <input required type="email" name="contact_email" autocomplete="email" 
                        value="{{ $old['contact_email'] ?? '' }}">
                </label>
                <div class="checkout-phone-field" data-phone-field data-language="{{ $isEnglish ? 'en' : 'ar' }}">
                    <label for="checkout-phone-local">{{ $isEnglish ? 'Mobile number' : 'رقم الجوال' }}</label>
                    <div class="checkout-phone-control" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
                        <button class="checkout-phone-country-button" type="button" data-country-button dir="ltr"
                            aria-haspopup="listbox" aria-expanded="false">
                            <span data-country-flag aria-hidden="true">🇸🇦</span>
                            <span data-country-dial>+966</span>
                            <span class="checkout-phone-chevron" aria-hidden="true"></span>
                        </button>
                        <input id="checkout-phone-local" class="checkout-phone-input" required
                            type="tel" name="contact_phone_local" inputmode="tel" autocomplete="tel-national"
                            maxlength="24" dir="ltr" placeholder="{{ $isEnglish ? '5XXXXXXXX' : '5XXXXXXXX' }}"
                            value="{{ $old['contact_phone_local'] ?? '' }}" aria-describedby="checkout-phone-hint">
                        <input type="hidden" name="contact_phone_country"
                            value="{{ $old['contact_phone_country'] ?? 'SA' }}" data-country-iso>
                    </div>
                    <div class="checkout-phone-dropdown" data-country-dropdown dir="{{ $isEnglish ? 'ltr' : 'rtl' }}" hidden>
                        <input type="search" class="checkout-phone-search" data-country-search
                            placeholder="{{ $isEnglish ? 'Search country or code' : 'ابحث باسم الدولة أو رمز الاتصال' }}"
                            aria-label="{{ $isEnglish ? 'Search country or code' : 'ابحث باسم الدولة أو رمز الاتصال' }}">
                        <div class="checkout-phone-country-options" data-country-options role="listbox"></div>
                    </div>
                    <small id="checkout-phone-hint" class="checkout-phone-hint" data-phone-hint>
                        {{ $isEnglish ? 'Choose a country code, then enter the rest of the number.' : 'اختر كود الدولة ثم أدخل باقي الرقم.' }}
                    </small>
                    <script type="application/json" data-phone-countries>@json($phoneCountries)</script>
                </div>
                <label>{{ $o['kind'] === 'hotel'
                    ? ($isEnglish ? 'Check-in date' : 'تاريخ الوصول')
                    : ($isEnglish ? 'Travel date' : 'تاريخ السفر') }}
                    <input required type="date" name="travel_date" min="{!! date('Y-m-d') !!}"
                        value="{{ $old['travel_date'] ?? $selectedDate }}"
                        @if($o['kind'] === 'flight')
                            data-flight-date-search
                            data-search-url="{{ $siteContextService->url('/search') }}"
                            data-routes="{{ json_encode($flightBookingPlan['routes'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                            data-trip="{{ $flightBookingPlan['trip'] ?? 'oneway' }}"
                            data-adults="{{ $flightTravelers['adults'] ?? 1 }}"
                            data-children="{{ $flightTravelers['children'] ?? 0 }}"
                            data-infants="{{ $flightTravelers['infants'] ?? 0 }}"
                            data-cabin="{{ $flightTravelers['cabin'] ?? 'economy' }}"
                            data-direct="{{ !empty($flightBookingPlan['direct']) ? '1' : '0' }}"
                            data-baggage="{{ !empty($flightBookingPlan['baggage']) ? '1' : '0' }}"
                        @endif>
                    @if($o['kind'] === 'flight')
                        <small class="checkout-guest-change-hint">
                            {{ $isEnglish
                                ? 'Choose another date to search this route again. Your traveler selection will be kept.'
                                : 'اختر تاريخًا آخر لإعادة البحث عن الرحلات على نفس المسار وبنفس عدد المسافرين.' }}
                        </small>
                    @endif()
                </label>
                @if($o['kind'] === 'hotel')
                    <label>تاريخ المغادرة
                        <input required type="date" name="end_date" min="{!! date('Y-m-d') !!}" 
                            value="{{ $old['end_date'] ?? $selectedEnd }}">
                    </label>
                @endif()
                @if($o['kind'] === 'flight')
                    <div class="checkout-traveler-picker form-grid" data-flight-traveler-picker
                        data-adults="{{ $flightTravelers['adults'] ?? 1 }}"
                        data-children="{{ $flightTravelers['children'] ?? 0 }}"
                        data-infants="{{ $flightTravelers['infants'] ?? 0 }}"
                        data-is-english="{{ $isEnglish ? '1' : '0' }}">
                        <label>{{ $isEnglish ? 'Adults (12+ years)' : 'البالغون (12 سنة فأكثر)' }}
                            <select data-flight-traveler-count="adults" aria-label="{{ $isEnglish ? 'Number of adults' : 'عدد البالغين' }}"></select>
                        </label>
                        <label>{{ $isEnglish ? 'Children (2–11 years)' : 'الأطفال (2–11 سنة)' }}
                            <select data-flight-traveler-count="children" aria-label="{{ $isEnglish ? 'Number of children' : 'عدد الأطفال' }}"></select>
                        </label>
                        <label>{{ $isEnglish ? 'Infants (under 2)' : 'الرضّع (أقل من سنتين)' }}
                            <select data-flight-traveler-count="infants" aria-label="{{ $isEnglish ? 'Number of infants' : 'عدد الرضّع' }}"></select>
                        </label>
                    </div>
                    <input type="hidden" name="guests" id="guests" value="{{ $selectedGuests }}">
                    <small class="checkout-guest-change-hint" data-traveler-total data-no-translate aria-live="polite"></small>
                @else
                    <label>عدد الضيوف
                        <select name="guests" id="guests">
                @endif()
