{{-- @preserve-markup --}}
<header>
    <div class="nav shell">
        <a class="logo" href="/admin/dashboard" aria-label="وجهة">
            <span class="brand-mark">
                <svg viewBox="0 0 48 48" aria-hidden="true">
                    <path d="M8 30 39 8 29 40 23 26Z"/>
                    <circle cx="15" cy="13" r="2"/>
                </svg>
            </span>
            <span class="brand-name">وجهة
            </span>
        </a>
        <button class="mobile-menu-button" type="button" aria-label="فتح القائمة" aria-controls="site-nav" 
            aria-expanded="false">
            <span>
            </span>
            <span>
            </span>
            <span>
            </span>
        </button>
        <nav id="site-nav" aria-label="القائمة الرئيسية">
            @if($canOpen('dashboard'))
                <a href="/admin/dashboard">الرئيسية
                </a>
            @endif()
            @if($canOpen('bookings'))
                <a href="/admin/bookings">الطلبات
                </a>
            @endif()
            @if($canOpen('offers'))
                <a href="/admin/offers">العروض
                </a>
            @endif()
            @if($canOpen('hotels'))
                <a href="/admin/hotels">الفنادق والغرف
                </a>
            @endif()
            @if($canOpen('users'))
                <a href="/admin/users">العملاء
                </a>
            @endif()
        </nav>
        <div class="nav-actions">
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="تفعيل الوضع الداكن" 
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
                <span class="theme-label">الوضع الداكن
                </span>
            </button>
            <details class="language-picker" aria-label="اللغة">
                <summary lang="ar">عربي
                </summary>
                <div class="language-picker-menu">
                    <a href="{{ $travelBookingService->languageLink('ar') }}" class="selected" 
                        lang="ar">العربية
                    </a>
                    <a href="{{ $travelBookingService->languageLink('en') }}" class="" lang="en">English
                    </a>
                </div>
            </details>
        </div>
    </div>
</header>
