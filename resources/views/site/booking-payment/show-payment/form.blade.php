{{-- @preserve-markup --}}
@inject('catalog', 'App\\Services\\CatalogTranslations')
@php($language = $language ?? $siteContextService->currentLanguage())
@php($isEnglish = $language === 'en')
@php($cardCheckoutActive = $booking['status'] === 'pending_payment' && $moyasarConfigured)
<link rel="stylesheet" href="{{ asset('assets/wijha-payment-card.css') }}?v=20261208-payment-brand-gap-3">

<section class="shell wijha-payment-page" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
    <div class="wijha-payment-head">
        <div class="wijha-payment-head-row">
            <div class="wijha-payment-head-copy">
                <span class="wijha-payment-kicker">{{ $isEnglish ? 'Secure checkout' : 'إتمام دفع آمن' }}</span>
                <h1>{{ $isEnglish ? 'Pay for your booking' : 'ادفع قيمة حجزك' }}</h1>
                <p>{{ $isEnglish ? 'Review the booking and enter your card details to continue.' : 'راجع تفاصيل الحجز وأدخل بيانات البطاقة للمتابعة.' }}</p>
            </div>
            @if(in_array(($booking['kind'] ?? ''), ['flight', 'hotel'], true) && $booking['status'] === 'pending_payment' && isset($paymentHoldSeconds))
                <div class="wijha-payment-hold-timer" data-payment-hold-timer
                     data-seconds="{{ (int) $paymentHoldSeconds }}"
                     data-expired-url="{{ $paymentHoldExpiredUrl }}"
                     role="timer" aria-live="polite">
                    <span class="wijha-payment-hold-label">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        {{ $isEnglish ? 'Time left to pay' : 'الوقت المتبقي لإتمام الدفع' }}
                    </span>
                    <strong data-payment-countdown dir="ltr">--:--:--</strong>
                </div>
            @endif
        </div>
    </div>

    <div class="wijha-payment-layout" dir="ltr">
      <aside class="wijha-payment-coupon" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
        {!! $travelDiscountsService->bookingDiscountForm($booking) !!}
      </aside>

      <div class="wijha-payment-shell" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
        <div class="wijha-payment-summary">
            <div class="wijha-payment-summary-copy">
                <small>{{ $isEnglish ? 'Booking reference' : 'رقم الحجز' }}</small>
                <strong dir="ltr">{{ $booking['reference_code'] }}</strong>
                <small class="wijha-payment-offer-label">{{ $isEnglish ? 'Selected offer' : 'العرض المختار' }}</small>
                <strong>{{ $catalog->offer($booking, 'title', false) }}</strong>
            </div>
            <div class="wijha-payment-summary-amount">
                <small>{{ $isEnglish ? 'Total due' : 'الإجمالي المستحق' }}</small>
                <strong>{!! $travelBookingService->money($booking['total']) !!}</strong>
            </div>
        </div>

        @if($booking['status'] === 'pending_payment')
            <div class="wijha-payment-method-picker" role="group" aria-label="{{ $isEnglish ? 'Choose a payment method' : 'اختر طريقة الدفع' }}">
                <button class="wijha-payment-method {{ $moyasarConfigured ? 'is-active' : 'is-disabled' }}" type="button" @if(!$moyasarConfigured) disabled aria-disabled="true" @else aria-pressed="true" @endif>
                    <span class="wijha-payment-method-symbol wijha-card-method-logos" aria-label="{{ $isEnglish ? 'Mada, Visa and Mastercard' : 'مدى وفيزا وماستركارد' }}">
                        <img class="wijha-mada-mini" src="{{ asset('assets/payment-logos/mada.svg') }}" alt="Mada">
                        <img src="{{ asset('assets/payment-logos/visa.png') }}" alt="Visa">
                        <i class="wijha-mastercard-mark" aria-label="Mastercard"></i>
                    </span>
                    <span class="wijha-payment-method-copy">
                        <strong>{{ $isEnglish ? 'Bank card' : 'بطاقة بنكية' }}</strong>
                        <small>{{ $isEnglish ? 'Mada · Visa · Mastercard' : 'مدى · Visa · Mastercard' }}</small>
                    </span>
                    <span class="wijha-payment-method-status">{{ $moyasarConfigured ? ($isEnglish ? 'Available' : 'متاح') : ($isEnglish ? 'Unavailable' : 'غير مفعّل') }}</span>
                </button>
                <form class="wijha-installment-option" method="post" action="{{ url('/payment/installment/tabby') }}">
                    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                    <input type="hidden" name="ref" value="{{ $booking['reference_code'] }}">
                    <button class="wijha-payment-method {{ $tabbyConfigured ? '' : 'is-disabled' }}" type="submit" @if(!$tabbyConfigured) disabled aria-disabled="true" @endif>
                    <span class="wijha-payment-method-brand wijha-brand-tabby"><img src="{{ asset('assets/payment-logos/tabby.svg') }}" alt="Tabby"></span>
                    <span class="wijha-payment-method-copy">
                        <strong>{{ $isEnglish ? 'Pay in installments' : 'التقسيط عبر تابي' }}</strong>
                        <small>{{ $isEnglish ? 'Installments at checkout' : 'قسّط دفعتك عند الدفع' }}</small>
                    </span>
                    <span class="wijha-payment-method-status">{{ $tabbyConfigured ? ($isEnglish ? 'Continue' : 'متاح') : ($isEnglish ? 'Not configured' : 'غير مفعّل') }}</span>
                    </button>
                    @if($tabbyConfigured)
                        <div class="wijha-installment-address" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
                            <label><span>{{ $isEnglish ? 'City' : 'المدينة' }}</span><input name="tabby_city" maxlength="100" required autocomplete="address-level2" placeholder="{{ $isEnglish ? 'City' : 'مثال: الرياض' }}"></label>
                            <label><span>{{ $isEnglish ? 'Street / building address' : 'الشارع / عنوان المبنى' }}</span><input name="tabby_address" maxlength="180" required autocomplete="street-address" placeholder="{{ $isEnglish ? 'Street and building' : 'اسم الشارع ورقم المبنى' }}"></label>
                            <label><span>{{ $isEnglish ? 'Postal code' : 'الرمز البريدي' }}</span><input name="tabby_zip" maxlength="20" required autocomplete="postal-code" inputmode="numeric"></label>
                            <small>{{ $isEnglish ? 'Tabby requires your billing/contact address for this travel booking.' : 'تحتاج تابي إلى عنوان الفوترة والتواصل الخاص بك لهذا الحجز.' }}</small>
                        </div>
                    @endif
                </form>
                @php($tamaraAvailable = $tamaraConfigured)
                <form class="wijha-installment-option" method="post" action="{{ url('/payment/installment/tamara') }}">
                    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
                    <input type="hidden" name="ref" value="{{ $booking['reference_code'] }}">
                    <button class="wijha-payment-method {{ $tamaraAvailable ? '' : 'is-disabled' }}" type="submit" @if(!$tamaraAvailable) disabled aria-disabled="true" @endif>
                    <span class="wijha-payment-method-brand wijha-brand-tamara"><img src="{{ asset('assets/payment-logos/tamara.svg') }}" alt="Tamara"></span>
                    <span class="wijha-payment-method-copy">
                        <strong>{{ $isEnglish ? 'Pay in installments' : 'التقسيط عبر تمارا' }}</strong>
                        <small>{{ $isEnglish ? 'Split your payment' : 'قسّط دفعتك عند الدفع' }}</small>
                    </span>
                    <span class="wijha-payment-method-status">{{ $tamaraAvailable ? ($isEnglish ? 'Continue' : 'متاح') : ($isEnglish ? 'Not configured' : 'غير مفعّل') }}</span>
                    </button>
                </form>
            </div>
        @endif

        <div class="wijha-payment-body" id="payment-form" @if($cardCheckoutActive)
             data-wijha-moyasar-checkout
             data-intent-url="{{ url('/payment/intent') }}"
             data-record-url="{{ url('/payment/record') }}"
             data-callback-url="{{ url($siteContextService->url('/payment/return', ['ref' => $booking['reference_code']])) }}"
             data-booking-id="{{ (int) $booking['id'] }}"
             data-csrf="{{ $siteContextService->csrf() }}"
             data-publishable-key="{{ config('moyasar.publishable_key') }}"
             data-language="{{ $isEnglish ? 'en' : 'ar' }}"
             @endif>
            @if($booking['status'] === 'pending_payment' && $moyasarConfigured)
                <div class="wijha-payment-visual">
                    <div class="wijha-card-scene" data-card-scene data-brand="unknown" aria-label="{{ $isEnglish ? 'Card preview' : 'معاينة البطاقة' }}">
                        <div class="wijha-bank-card">
                            <div class="wijha-card-face wijha-card-front">
                                <div class="wijha-card-top">
                                    <span class="wijha-card-wordmark"><span class="wijha-card-wordmark-icon">و</span>{{ $isEnglish ? 'WIJHA' : 'وجهة' }}</span>
                                    <span class="wijha-card-contactless" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M7 8.5a5 5 0 0 1 0 7M10 6a8.5 8.5 0 0 1 0 12M13 3.5a12 12 0 0 1 0 17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                    </span>
                                </div>
                                <div class="wijha-card-chip-row"><span class="wijha-card-chip" aria-hidden="true"></span><span class="wijha-card-network wijha-network-logo" data-card-front-logo data-brand="unknown">{{ $isEnglish ? 'WIJHA' : 'وجهة' }}</span></div>
                                <div class="wijha-card-number" data-card-preview-number dir="ltr">•••• •••• •••• ••••</div>
                                <div class="wijha-card-bottom">
                                    <div class="wijha-card-holder-wrap"><small>{{ $isEnglish ? 'CARDHOLDER' : 'حامل البطاقة' }}</small><strong class="wijha-card-holder" data-card-preview-name>{{ $isEnglish ? 'CARDHOLDER NAME' : 'اسم حامل البطاقة' }}</strong></div>
                                    <div class="wijha-card-expiry-wrap"><small>{{ $isEnglish ? 'EXPIRES' : 'صالحة حتى' }}</small><strong class="wijha-card-expiry" data-card-preview-expiry dir="ltr">MM/YY</strong></div>
                                </div>
                            </div>
                            <div class="wijha-card-face wijha-card-back">
                                <div class="wijha-card-back-stripe"></div>
                                <div class="wijha-card-signature-row"><span class="wijha-card-signature"></span><strong class="wijha-card-cvv" data-card-preview-cvv>•••</strong></div>
                                <div class="wijha-card-back-bottom"><span>{{ $isEnglish ? 'SECURE PAYMENT' : 'دفع آمن' }}</span><span class="wijha-card-back-brand" data-card-back-logo data-brand="unknown">{{ $isEnglish ? 'WIJHA' : 'وجهة' }}</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="wijha-network-accepted" aria-label="{{ $isEnglish ? 'Accepted cards' : 'البطاقات المقبولة' }}">
                        <span data-brand="mada"><img src="{{ asset('assets/payment-logos/mada.svg') }}" alt="Mada"></span><span data-brand="visa"><img src="{{ asset('assets/payment-logos/visa.png') }}" alt="Visa"></span><span data-brand="mastercard"><i class="wijha-mastercard-mark" aria-hidden="true"></i></span>
                    </div>
                    <div class="wijha-payment-safe">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 2.9 8.3 7 10 4.1-1.7 7-5.5 7-10V6l-7-3Z" stroke="currentColor" stroke-width="1.8"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>{{ $isEnglish ? 'Your card number and security code go directly to Moyasar.' : 'رقم البطاقة ورمز الأمان يُرسلان مباشرة إلى ميسر.' }}</span>
                    </div>
                </div>

                <div class="wijha-payment-form-panel">
                    <h2 class="wijha-payment-form-title">{{ $isEnglish ? 'Card details' : 'بيانات البطاقة' }}</h2>
                    <p class="wijha-payment-form-subtitle">{{ $isEnglish ? 'We accept Mada, Visa and Mastercard.' : 'نقبل مدى وفيزا وماستركارد.' }}</p>
                    <div class="wijha-payment-error" data-card-error role="alert" hidden></div>
                    <form class="wijha-card-form" data-card-form autocomplete="on" novalidate>
                        <label>
                            <span>{{ $isEnglish ? 'Name on card' : 'الاسم على البطاقة' }}</span>
                            <input data-card-name name="cardholder" type="text" autocomplete="cc-name" maxlength="80" placeholder="{{ $isEnglish ? 'As printed on card' : 'كما هو مطبوع على البطاقة' }}" required>
                        </label>
                        <label>
                            <span>{{ $isEnglish ? 'Card number' : 'رقم البطاقة' }}</span>
                            <span class="wijha-card-number-wrap">
                                <span class="wijha-card-brand-field wijha-network-logo" data-card-field-logo data-brand="unknown" aria-hidden="true">{{ $isEnglish ? 'WIJHA' : 'وجهة' }}</span>
                                <input class="wijha-card-number-input" data-card-number name="cardnumber" type="text" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="0000 0000 0000 0000" dir="ltr" required>
                            </span>
                        </label>
                        <div class="wijha-card-fields-row">
                            <label>
                                <span>{{ $isEnglish ? 'Expiry date' : 'تاريخ الانتهاء' }}</span>
                                <span class="wijha-card-expiry-fields">
                                    <input data-card-month name="cc-exp-month" type="text" inputmode="numeric" autocomplete="cc-exp-month" maxlength="2" placeholder="MM" aria-label="{{ $isEnglish ? 'Expiry month' : 'شهر الانتهاء' }}" dir="ltr" required>
                                    <input data-card-year name="cc-exp-year" type="text" inputmode="numeric" autocomplete="cc-exp-year" maxlength="4" placeholder="YYYY" aria-label="{{ $isEnglish ? 'Expiry year' : 'سنة الانتهاء' }}" dir="ltr" required>
                                </span>
                            </label>
                            <label>
                                <span>{{ $isEnglish ? 'Security code' : 'رمز الأمان' }}</span>
                                <input class="wijha-card-cvv-input" data-card-cvv name="cc-csc" type="password" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="CVV" dir="ltr" required>
                            </label>
                        </div>
                        <button class="wijha-card-submit" data-card-submit type="submit">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M3 10h18M7 15h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            <span data-submit-label>{{ $isEnglish ? 'Pay securely' : 'ادفع بأمان' }}</span>
                        </button>
                    </form>
                    <p class="wijha-payment-policy">{{ $isEnglish ? 'Payment is confirmed only after verification with Moyasar and your bank.' : 'يُعتمد الدفع بعد التحقق من العملية لدى ميسر والبنك.' }}</p>
                </div>
            @elseif($booking['status'] === 'pending_payment')
                <div class="wijha-payment-state wijha-payment-setup-state">
                    <strong>{{ $isEnglish ? 'Card payment is not available yet' : 'الدفع بالبطاقة غير متاح حاليًا' }}</strong>
                    @if(($moyasarSetupReason ?? '') === 'disabled')
                        <p>{{ $isEnglish ? 'Set MOYASAR_ENABLED=true in .env, then run php artisan config:clear and restart the local server.' : 'فعّل MOYASAR_ENABLED=true في ملف .env، ثم شغّل php artisan config:clear وأعد تشغيل الخادم المحلي.' }}</p>
                    @elseif(($moyasarSetupReason ?? '') === 'keys')
                        <p>{{ $isEnglish ? 'The Moyasar keys are not loaded. Check MOYASAR_PUBLISHABLE_KEY and MOYASAR_SECRET_KEY in .env, then run php artisan config:clear.' : 'مفاتيح ميسر غير محمّلة. راجع MOYASAR_PUBLISHABLE_KEY وMOYASAR_SECRET_KEY في ملف .env، ثم شغّل php artisan config:clear.' }}</p>
                    @else
                        <p>{{ $isEnglish ? 'Enable the Visa/card payment method in the site payment methods settings.' : 'فعّل طريقة الدفع بالبطاقة من إعدادات طرق الدفع في الموقع.' }}</p>
                    @endif
                </div>
            @elseif(in_array($booking['status'], ['paid', 'paid_demo'], true))
                <div class="wijha-payment-state">
                    <p class="wijha-payment-success">{{ $booking['status'] === 'paid_demo' ? ($isEnglish ? 'Legacy demo payment.' : 'عملية دفع تجريبية قديمة.') : ($isEnglish ? 'This booking has already been paid.' : 'تم دفع قيمة هذا الحجز بالفعل.') }}</p>
                    <a class="btn" href="{{ $siteContextService->url('/confirmation', ['ref' => $booking['reference_code']]) }}">{{ $isEnglish ? 'View confirmation' : 'عرض التأكيد' }}</a>
                </div>
            @else
                <div class="wijha-payment-state">{{ $isEnglish ? 'This booking was cancelled.' : 'تم إلغاء هذا الحجز.' }}</div>
            @endif
        </div>
    </div>
    </div>
</section>

@if($booking['status'] === 'pending_payment')
    <script src="{{ asset('assets/payment-hold-timer.js') }}?v=1" defer></script>
@endif
@if($cardCheckoutActive)
    <script src="{{ asset('assets/wijha-payment-card.js') }}?v=20261209-late-refund-1" defer></script>
@endif

