{{-- @preserve-markup --}}
<footer>
    <div class="shell footer-intro">
        <div>
            <span class="eyebrow">{!! $lang === 'en' ? 'YOUR NEXT JOURNEY' : 'رحلتك القادمة' !!}
            </span>
            <h2>{!! $lang === 'en' ? 'Discover more places with Wijha' : 'اكتشف وجهات أكثر مع وجهة' !!}
            </h2>
            <p>{!! $lang === 'en' ? 'Explore sample flights and stays in many cities. All prices and ' . 
                'reservations are illustrative.' : 'استكشف رحلات وإقامات تجريبية في مدن عديدة. جميع الأسعار 
                والحجوزات توضيحية.' !!}
            </p>
        </div>
        <a class="btn" href="/search">{!! $lang === 'en' ? 'Explore offers' : 'تصفح العروض' !!} ←
        </a>
    </div>
    <div class="shell footer-grid">
        <div>
            <a class="logo footer-logo" href="/">
                <span class="brand-mark">
                    <svg viewBox="0 0 48 48" aria-hidden="true">
                        <path d="M8 30 39 8 29 40 23 26Z"/>
                        <circle cx="15" cy="13" r="2"/>
                    </svg>
                </span>
                <span class="brand-name">وجهة
                </span>
            </a>
            <p>كل رحلة تبدأ بوجهة. استكشف الرحلات والإقامات من مكان واحد.
            </p>
            <div class="socials">
                @foreach($socials as [$type, $label, $link])
                    @include('shared.portal-layout.page.content')
                @endforeach()
            </div>
        </div>
        <div>
            <h3>استكشف
            </h3>
            <a href="/search?kind=flight">رحلات الطيران
            </a>
            <a href="/search?kind=hotel">الفنادق والإقامات
            </a>
            <a href="/guide">دليل السفر والمساعدة
            </a>
            <a href="/my">حجوزاتي
            </a>
        </div>
        <div>
            <h3>حسابك
            </h3>
            <a href="/register">إنشاء حساب
            </a>
            <a href="/login">تسجيل الدخول
            </a>
            <a href="/account">الملف الشخصي
            </a>
        </div>
        <div>
            <h3>{{ __('ui.footer_important_title') }}
            </h3>
            <p>{{ __('ui.footer_baggage_note') }}
            </p>
            <p>{{ __('ui.footer_passenger_name_note') }}
            </p>
        </div>
        <div>
            <h3>{!! $lang === 'en' ? 'Popular destinations' : 'وجهات رائجة' !!}
            </h3>
            <a href="/search?kind=flight&amp;to=دبي">{!! $lang === 'en' ? 'Dubai' : 'دبي' !!}
            </a>
            <a 
                href="/search?kind=flight&amp;to=القاهرة">{!! $lang === 'en' ? 'Cairo' : 
                'القاهرة' !!}
            </a>
            <a 
                href="/search?kind=flight&amp;to=إسطنبول">{!! $lang === 'en' ? 'Istanbul' : 
                'إسطنبول' !!}
            </a>
            <a 
                href="/search?kind=hotel&amp;to=الرياض">{!! $lang === 'en' ? 'Riyadh hotels' : 
                'فنادق الرياض' !!}
            </a>
        </div>
    </div>
    <div class="shell footer-extra">
        <div>
            <h3>{!! $lang === 'en' ? 'Explore more destinations' : 'استكشف وجهات أكثر' !!}
            </h3>
            <div class="footer-chips">
                <a 
                    href="/search?kind=flight&amp;to=لندن">{!! $lang === 'en' ? 'London' : 'لندن' 
                    !!}
                </a>
                <a 
                    href="/search?kind=flight&amp;to=باريس">{!! $lang === 'en' ? 'Paris' : 
                    'باريس' !!}
                </a>
                <a 
                    href="/search?kind=flight&amp;to=بانكوك">{!! $lang === 'en' ? 'Bangkok' : 
                    'بانكوك' !!}
                </a>
                <a 
                    href="/search?kind=hotel&amp;to=جدة">{!! $lang === 'en' ? 'Jeddah hotels' : 
                    'فنادق جدة' !!}
                </a>
                <a 
                    href="/search?kind=hotel&amp;to=دبي">{!! $lang === 'en' ? 'Dubai hotels' : 
                    'فنادق دبي' !!}
                </a>
            </div>
        </div>
        <div class="footer-extra-help">
            <span>{!! $lang === 'en' ? 'Need to know more?' : 'تحتاج تعرف أكثر؟' !!}
            </span>
            <a href="/#home-faq">{!! $lang === 'en' ? 'Frequently asked questions' : 'الأسئلة الشائعة' !!} ↗
            </a>
        </div>
    </div>
    @php($footerPaymentMethods = app(\App\Services\PaymentMethodCatalogService::class)->enabled())
    @if(count($footerPaymentMethods))
        <section class="shell footer-payment-strip" aria-label="{{ $lang === 'en' ? 'Available payment methods' : 'وسائل الدفع المتاحة' }}">
            <div class="footer-payment-copy">
                <span>{{ $lang === 'en' ? 'PAYMENT OPTIONS' : 'وسائل الدفع' }}</span>
                <strong>{{ $lang === 'en' ? 'Choose the way that suits you' : 'طرق دفع تناسبك' }}</strong>
            </div>
            <div class="footer-payment-brands">
                @foreach($footerPaymentMethods as $footerPaymentMethod)
                    @php($footerPaymentIcon = match ($footerPaymentMethod['icon'] ?? '') { 'visa' => 'visa.png', 'tabby' => 'tabby.svg', 'tamara' => 'tamara.svg', default => null })
                    <span class="footer-payment-brand" aria-label="{{ $lang === 'en' ? $footerPaymentMethod['name_en'] : $footerPaymentMethod['name_ar'] }}">
                        @if($footerPaymentIcon)
                            <img src="/assets/payment-logos/{{ $footerPaymentIcon }}" alt="{{ $lang === 'en' ? $footerPaymentMethod['name_en'] : $footerPaymentMethod['name_ar'] }}" width="76" height="34" loading="lazy">
                        @else
                            <span class="footer-payment-wordmark">{{ $lang === 'en' ? $footerPaymentMethod['name_en'] : $footerPaymentMethod['name_ar'] }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </section>
    @endif
    <div class="shell footer-bottom">
        <span>© {!! date('Y') !!} وجهة. جميع الحقوق محفوظة.
        </span>
        <span>صُنع لتجربة حجز أوضح وأسهل.
        </span>
    </div>
</footer>
