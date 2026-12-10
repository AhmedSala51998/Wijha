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
    <section class="shell footer-payments" aria-label="{{ $lang === 'en' ? 'Payment methods' : 'وسائل الدفع' }}">
        <div class="footer-payments-heading">
            <div>
                <span class="footer-payments-kicker">{{ $lang === 'en' ? 'SECURE CHECKOUT' : 'دفع آمن ومرن' }}</span>
                <h3>{{ $lang === 'en' ? 'Payment methods' : 'طرق الدفع' }}</h3>
            </div>
            <p>{{ $lang === 'en' ? 'Choose a bank card or an installment provider at checkout.' : 'اختر البطاقة البنكية أو مزود التقسيط المناسب عند إتمام الحجز.' }}</p>
        </div>
        <div class="footer-payment-brands" role="list">
            <span class="footer-payment-brand footer-payment-card-brand" role="listitem" aria-label="Mada">
                <img src="{{ asset('assets/payment-logos/mada.svg') }}" alt="Mada">
            </span>
            <span class="footer-payment-brand footer-payment-card-brand" role="listitem" aria-label="Visa">
                <img src="{{ asset('assets/payment-logos/visa.png') }}" alt="Visa">
            </span>
            <span class="footer-payment-brand footer-payment-card-brand footer-payment-mastercard" role="listitem" aria-label="Mastercard">
                <svg viewBox="0 0 56 36" aria-hidden="true"><circle cx="22" cy="18" r="14"/><circle cx="34" cy="18" r="14"/></svg>
                <span>mastercard</span>
            </span>
            <span class="footer-payment-brand footer-payment-bnpl" role="listitem" aria-label="Tabby">
                <img src="{{ asset('assets/payment-logos/tabby.svg') }}" alt="Tabby">
            </span>
            <span class="footer-payment-brand footer-payment-bnpl" role="listitem" aria-label="Tamara">
                <img src="{{ asset('assets/payment-logos/tamara.svg') }}" alt="Tamara">
            </span>
            <span class="footer-payment-brand footer-payment-bnpl footer-payment-wordmark footer-payment-emkan" role="listitem" aria-label="Emkan">
                <strong>EMKAN</strong><small>إمكان</small>
            </span>
            <span class="footer-payment-brand footer-payment-bnpl footer-payment-wordmark footer-payment-quara" role="listitem" aria-label="Quara Finance">
                <strong>QUARA</strong><small>FINANCE</small>
            </span>
        </div>
        <p class="footer-payment-note">{{ $lang === 'en' ? 'Installment options are subject to provider eligibility and merchant activation.' : 'خيارات التقسيط تخضع لموافقة المزود وتفعيل حساب التاجر.' }}</p>
    </section>
    <div class="shell footer-bottom">
        <span>© {!! date('Y') !!} وجهة. جميع الحقوق محفوظة.
        </span>
        <span>صُنع لتجربة حجز أوضح وأسهل.
        </span>
    </div>
</footer>
