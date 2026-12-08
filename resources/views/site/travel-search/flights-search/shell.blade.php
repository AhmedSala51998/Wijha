{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/flights.css?v=4">
<section class="search-error-page" aria-labelledby="search-error-title">
    <article class="search-error-card" role="alert">
        <span class="search-error-icon" aria-hidden="true">
            <svg viewBox="0 0 72 72" fill="none">
                <circle cx="36" cy="36" r="31" fill="currentColor" opacity=".1"/>
                <path d="M17 39.5 31 37l20-14c3-2 7-2 8-.5 1 1.5 0 3.5-3 5.5L39 43l-4 13-5-2 2-11-11 1-4-4.5Z" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/>
                <path d="m31 36-9-10 4-2 14 8" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M46 49h11" stroke="#e3a23c" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </span>
        <span class="search-error-eyebrow">{{ $bookingLifecycleService->serviceText('بحث الرحلات', 'Flight search') }}</span>
        <h1 id="search-error-title">{{ $bookingLifecycleService->serviceText('راجع بيانات البحث', 'Check your search details') }}</h1>
        <p>{{ $message }}</p>
        <a class="search-error-action" href="{{ $searchUrl }}">{{ $bookingLifecycleService->serviceText('العودة إلى البحث', 'Back to flight search') }}</a>
    </article>
</section>
