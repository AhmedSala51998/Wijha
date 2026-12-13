{{-- @preserve-markup --}}
@if($key === 'contact_phone')
    <div class="checkout-phone-field" data-phone-field data-language="{{ $isEnglish ? 'en' : 'ar' }}">
        <label for="hotel-checkout-phone-local">{{ $bookingLifecycleService->serviceText(...$label) }}</label>
        <div class="checkout-phone-control" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
            <button class="checkout-phone-country-button" type="button" data-country-button dir="ltr" aria-haspopup="listbox" aria-expanded="false">
                <span data-country-flag aria-hidden="true">🇸🇦</span><span data-country-dial>+966</span><span class="checkout-phone-chevron" aria-hidden="true"></span>
            </button>
            <input id="hotel-checkout-phone-local" class="checkout-phone-input" required type="tel" name="contact_phone_local" inputmode="tel" autocomplete="tel-national" maxlength="24" dir="ltr" placeholder="5XXXXXXXX" value="" aria-describedby="hotel-checkout-phone-hint">
            <input type="hidden" name="contact_phone_country" value="SA" data-country-iso>
        </div>
        <div class="checkout-phone-dropdown" data-country-dropdown dir="{{ $isEnglish ? 'ltr' : 'rtl' }}" hidden>
            <input type="search" class="checkout-phone-search" data-country-search placeholder="{{ $isEnglish ? 'Search country or code' : 'ابحث باسم الدولة أو رمز الاتصال' }}" aria-label="{{ $isEnglish ? 'Search country or code' : 'ابحث باسم الدولة أو رمز الاتصال' }}">
            <div class="checkout-phone-country-options" data-country-options role="listbox"></div>
        </div>
        <small id="hotel-checkout-phone-hint" class="checkout-phone-hint" data-phone-hint>{{ $isEnglish ? 'Choose a country code, then enter the rest of the number.' : 'اختر كود الدولة ثم أدخل باقي الرقم.' }}</small>
        <script type="application/json" data-phone-countries>@json($phoneCountries)</script>
    </div>
@else
<label>{{ $bookingLifecycleService->serviceText(...$label) }}
    <input required {!! $key === "contact_email" ? 'type="email"' : "" !!} maxlength="150" 
        name="{!! $key !!}" 
        value="{{ $key === "contact_name" ? $travelBookingService->user()["name"] : ($key === 
        "contact_email" ? $travelBookingService->user()["email"] : "") }}">
</label>
@endif
