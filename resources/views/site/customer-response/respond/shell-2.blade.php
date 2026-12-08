{{-- @preserve-markup --}}
<section class="database-error-card" role="alert" aria-labelledby="database-error-title" dir="{{ $en ? 'ltr' : 'rtl' }}">
    <div class="database-error-icon" aria-hidden="true">
        <svg viewBox="0 0 48 48" fill="none">
            <ellipse cx="19" cy="10" rx="12" ry="5" stroke="currentColor" stroke-width="2.4"/>
            <path d="M7 10v18c0 2.8 5.4 5 12 5 1.2 0 2.3-.1 3.4-.2M31 10v9" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M7 19c0 2.8 5.4 5 12 5 1.4 0 2.7-.1 3.9-.3M7 28c0 2.8 5.4 5 12 5" stroke="currentColor" stroke-width="2.4"/>
            <path d="m34 25 9 16H25l9-16Z" fill="currentColor"/>
            <path d="M34 30v5m0 2.8v.2" stroke="white" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </div>
    <div class="database-error-content">
        <span class="database-error-kicker">{{ $en ? 'Temporary service issue' : 'مشكلة مؤقتة في الخدمة' }}</span>
        <h1 id="database-error-title">{{ $en ? 'Could not connect to the database' : 'تعذر الاتصال بقاعدة البيانات' }}</h1>
        <p>{{ $en ? 'Check the database settings in the .env file and make sure the database has been created and imported. Once corrected, try again.' : 'تحقق من إعدادات قاعدة البيانات في ملف .env، وتأكد من إنشائها واستيراد بياناتها. بعد تصحيح الإعدادات، حاول مرة أخرى.' }}</p>
        <div class="database-error-actions">
            <a class="btn database-error-retry" href="{{ url()->current() }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.7-3L3 11m0-5v5h5m-4 2a8 8 0 0 0 14.7 3L21 13m0 5v-5h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                {{ $en ? 'Try again' : 'إعادة المحاولة' }}
            </a>
            <a class="btn secondary database-error-home" href="{{ url('/') }}">{{ $en ? 'Back to home' : 'العودة للرئيسية' }}</a>
        </div>
    </div>
</section>
