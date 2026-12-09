{{-- @preserve-markup --}}
@php($english = ($language ?? 'ar') === 'en')
<style>
    .order-missing.section.travel-document-unavailable {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: clamp(460px, 66vh, 720px);
        padding: clamp(36px, 6vh, 64px) 24px;
        background: transparent;
    }

    .travel-document-unavailable .order-missing-card {
        width: min(100%, 740px);
    }

    @media (max-width: 600px) {
        .order-missing.section.travel-document-unavailable {
            min-height: clamp(430px, 62vh, 620px);
            padding-block: 30px;
        }
    }
</style>
<section class="shell section order-missing travel-document-unavailable" aria-labelledby="travel-document-unavailable-title">
    <div class="order-missing-card">
        <span class="order-missing-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14 7.5h13l8 8V39a2.5 2.5 0 0 1-2.5 2.5h-18A2.5 2.5 0 0 1 12 39V10a2.5 2.5 0 0 1 2-2.5Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M27 8v9h8M18 25h12M18 31h8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="m31 25 2.1 4.2 4.6.7-3.3 3.2.8 4.6-4.2-2.2-4.1 2.2.8-4.6-3.4-3.2 4.7-.7L31 25Z" fill="#E6A23B" stroke="#E6A23B" stroke-linejoin="round"/>
            </svg>
        </span>
        <p class="order-missing-eyebrow">{{ $english ? 'TRAVEL DOCUMENT' : 'مستند الحجز' }}</p>
        <h1 id="travel-document-unavailable-title">
            {{ $english ? 'This document is not available yet' : 'مستند الرحلة غير متاح لهذا الطلب' }}
        </h1>
        <p class="order-missing-copy">
            {{ $english
                ? 'Travel documents are available for completed demo bookings only. Check that your booking is marked as completed, then open the document again from your booking details.'
                : 'يتاح مستند الرحلة للطلبات التجريبية المكتملة فقط. تأكد من ظهور حالة الطلب «مكتمل تجريبيًا»، ثم افتح المستند مرة أخرى من تفاصيل الحجز.' }}
        </p>
        <div class="order-missing-actions">
            <a class="btn secondary" href="{{ route('site.home') }}">
                {{ $english ? 'Back to homepage' : 'العودة إلى الرئيسية' }}
            </a>
        </div>
    </div>
</section>
