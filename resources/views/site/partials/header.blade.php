{{-- @preserve-markup --}}
<header>
    <div class="nav shell">
        <a class="logo" href="/" aria-label="وجهة">
            <span class="brand-mark">
                <svg viewBox="0 0 48 48" aria-hidden="true">
                    <path d="M8 30 39 8 29 40 23 26Z"/>
                    <circle cx="15" cy="13" r="2"/>
                </svg>
            </span>
            <span class="brand-name">وجهة
            </span>
        </a>
        <button class="mobile-menu-button" type="button" 
            aria-label="{!! $lang === 'en' ? 'Open menu' : 'فتح القائمة' !!}" aria-controls="site-nav" 
            aria-expanded="false">
            <span>
            </span>
            <span>
            </span>
            <span>
            </span>
        </button>
        <nav id="site-nav" aria-label="القائمة الرئيسية">
            <a href="/">
                <svg class="nav-link-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>
                </svg>
                <span>الرئيسية
                </span>
            </a>
            <a href="/search?kind=flight">
                <svg class="nav-link-icon nav-plane-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path 
                        d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 
                        1v-1.5L13 19v-5.5L21 16Z"/>
                </svg>
                <span>الطيران
                </span>
            </a>
            <a href="/search?kind=hotel">
                <svg class="nav-link-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path 
                        d="M3 21V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v16M3 10h18M7 7h.01M12 7h.01M17 7h.01M8 
                        21v-6h8v6"/>
                </svg>
                <span>الفنادق
                </span>
            </a>
            <a href="/my">
                <svg class="nav-link-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 3h12a2 2 0 0 1 2 2v16l-8-4-8 4V5a2 2 0 0 1 2-2zM8 8h8M8 12h8"/>
                </svg>
                <span>طلباتي
                </span>
            </a>
            <a href="/account">
                <svg class="nav-link-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21a8 8 0 0 1 16 0"/>
                </svg>
                <span>حسابي
                </span>
            </a>
        </nav>
        <div class="nav-actions">
            <button class="theme-toggle" type="button" data-theme-toggle 
                aria-label="{!! $lang === 'en' ? 'Switch to dark mode' : 'تفعيل الوضع الداكن' !!}" 
                aria-pressed="false">
                <svg class="theme-icon moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                    stroke-width="1.8" aria-hidden="true">
                    <path d="M20.2 15.6A8.5 8.5 0 0 1 8.4 3.8 8.5 8.5 0 1 0 20.2 15.6Z"/>
                </svg>
                <svg class="theme-icon sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                    stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path 
                        d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.5 1.5m11.2 11.2 1.5 1.5M19.1 4.9l-1.5 
                        1.5M6.4 17.6l-1.5 1.5"/>
                </svg>
                <span class="theme-label">{!! $lang === 'en' ? 'Dark mode' : 'الوضع الداكن' !!}
                </span>
            </button>
            <details class="language-picker" aria-label="اللغة">
                <summary lang="{!! $lang === 'en' ? 'en' : 'ar' !!}">{!! $lang === 'en' ? 'EN' : 'عربي' !!}
                </summary>
                <div class="language-picker-menu">
                    <a href="{{ $travelBookingService->languageLink('ar') }}" 
                        class="{!! $lang === 'ar' ? 'selected' : '' !!}" lang="ar">العربية
                    </a>
                    <a href="{{ $travelBookingService->languageLink('en') }}" 
                        class="{!! $lang === 'en' ? 'selected' : '' !!}" lang="en">English
                    </a>
                </div>
            </details>
        </div>
    </div>
</header>
