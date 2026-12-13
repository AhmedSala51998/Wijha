{{-- @preserve-markup --}}
@php($isHotel = $isHotel ?? false)
@php($isEnglish = $isEnglish ?? false)
@php($selectionTitle = $selectionTitle ?? ($isHotel ? 'راجع اختيار الفندق' : 'راجع اختيار الرحلة'))
@php($searchUrl = $searchUrl ?? ($isHotel ? '/search?kind=hotel' : '/search?kind=flight'))
@php($message = $e->getMessage())
@if($isEnglish && str_contains($message, 'انتهت صفحة الحجز'))
    @php($message = 'The booking form expired or was already submitted. Reopen the booking details and try again.')
@endif
<section class="shell section narrow site-selection-error" data-kind="{{ $isHotel ? 'hotel' : 'flight' }}" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
    <article class="site-selection-error-card">
        <div class="site-selection-error-heading">
            <span class="site-selection-error-icon" aria-hidden="true">
                @if($isHotel)
                    <svg viewBox="0 0 48 48" fill="none"><path d="M8 41V14l16-8 16 8v27M5 41h38M18 41V27h12v14M15 18h4m10 0h4M15 24h4m10 0h4" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                @else
                    <svg viewBox="0 0 48 48" fill="none"><path d="m5 27 16-4 10-15c1.7-2.5 5.4-1.2 4.9 1.7l-2.1 11 8.7 5c2.5 1.4 1.6 5.2-1.2 5.1l-10.6-.4-8.5 12c-1.6 2.3-5.1 1.2-4.9-1.7l.9-10.2-11.7 1C2.5 31.7 2.3 27.8 5 27Z" stroke="currentColor" stroke-width="2.3" stroke-linejoin="round"/></svg>
                @endif
            </span>
            <div>
                <span class="site-selection-error-kicker">{{ $isEnglish ? 'BOOKING CHECK' : 'التحقق من الحجز' }}</span>
                <h1>{{ $selectionTitle }}</h1>
            </div>
        </div>
        <div class="site-selection-error-message" role="alert">
            <span class="site-selection-alert-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/></svg></span>
            <p>{{ $message }}</p>
        </div>
        <a class="site-selection-error-action" href="{{ $searchUrl }}">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 6 4 12l6 6m-6-6h16"/></svg>
            <span>{{ $isEnglish ? ($isHotel ? 'Back to hotel search' : 'Back to flight search') : 'العودة إلى '.($isHotel ? 'بحث الفنادق' : 'بحث الطيران') }}</span>
        </a>
    </article>
</section>
