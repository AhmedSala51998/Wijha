{{-- @preserve-markup --}}
<section class="shell section order-missing" aria-labelledby="payment-order-missing-title" dir="{{ $language === 'en' ? 'ltr' : 'rtl' }}">
    <div class="order-missing-card">
        <span class="order-missing-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="21" cy="21" r="13.5" stroke="currentColor" stroke-width="2.5"/>
                <path d="m31 31 9 9M16.5 17.5h9M16.5 23h5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M31.5 12.5 38 6m-5.5 0H38v5.5" stroke="#E6A23B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <p class="order-missing-eyebrow">{{ $language === 'en' ? 'PAYMENT DETAILS' : 'تفاصيل الدفع' }}</p>
        <h1 id="payment-order-missing-title">{{ $language === 'en' ? 'We couldn’t find this order' : 'الطلب غير موجود في حسابك' }}</h1>
        <p class="order-missing-copy">
            {{ $language === 'en'
                ? 'The booking link may be incorrect, or this order may belong to another account. Open My bookings to find your reservation.'
                : 'قد يكون رابط الدفع غير صحيح، أو أن الطلب مرتبط بحساب آخر. افتح طلباتي للوصول إلى حجزك.' }}
        </p>
        <div class="order-missing-actions">
            <a class="btn" href="{{ route('site.my') }}">{{ $language === 'en' ? 'View my bookings' : 'عرض طلباتي' }}</a>
            <a class="btn secondary" href="{{ route('site.home') }}">{{ $language === 'en' ? 'Back to home' : 'العودة للرئيسية' }}</a>
        </div>
        <p class="order-missing-help">
            {{ $language === 'en' ? 'Still need help?' : 'ما زلت بحاجة للمساعدة؟' }}
            <a href="{{ route('site.support') }}">{{ $language === 'en' ? 'Contact the Wijha team' : 'تواصل مع فريق وجهة' }}</a>
        </p>
    </div>
</section>
