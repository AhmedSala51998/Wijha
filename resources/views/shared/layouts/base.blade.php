{{-- @preserve-markup --}}
<!doctype html>
<html lang="{!! $lang !!}" dir="{!! $dir !!}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="description" content="وجهة، نموذج حجز سفر عربي تجريبي">
        <title>{{ $title }} | وجهة
        </title>
        <script>try{document.documentElement.dataset.theme=localStorage.getItem("{!! $themeKey 
            !!}")==="dark"?"dark":"light"}catch(e){document.documentElement.dataset.theme="light"}
        </script>
        <link rel="stylesheet" href="/assets/loader.css">
        <script src="/assets/loader.js?v={!! (string) @filemtime(public_path('assets/loader.js')) !!}&amp;rev=dialog-submit-no-loader-v2">
        </script>
        <link rel="stylesheet" href="/assets/style.css?v=20261207-checkout-traveler-categories-v1&amp;rev=login-eye-phone-border-glow-v2-db-error-card-v1-order-missing-v1">
        <link rel="stylesheet" href="/assets/dark-mode.css?v=20261207-checkout-traveler-categories-v1&amp;rev=db-error-card-v1-order-missing-v1">
        <link rel="stylesheet" href="/assets/journey.css">
        <link rel="stylesheet" href="/assets/travel-services.css">
        <link rel="stylesheet" href="/assets/account.css?v=20261203-loyalty-redesign">
        <link rel="stylesheet" href="/assets/flight-connections.css">
        <link rel="stylesheet" href="/assets/public-refresh.css?v=20261208-invoice-header-sticky-scope&amp;rev=customer-invoice-navbar-scroll-v2">
        <link rel="stylesheet" href="/assets/admin-time-picker.css?v=4">
        <style>html,body{overflow-x:hidden!important;max-width:100%!important}
            html:has(body.public-site),body.public-site,body.public-site>footer{overflow-x:clip!important;
            width:100%!important;max-width:100%!important}
            html::-webkit-scrollbar:horizontal,body::-webkit-scrollbar:horizontal,
            body.public-site *::-webkit-scrollbar:horizontal{display:none!important;
            width:0!important;height:0!important;min-height:0!important}
            html::-webkit-scrollbar-track:horizontal,body::-webkit-scrollbar-track:horizontal,
            body.public-site *::-webkit-scrollbar-track:horizontal{display:none!important;
            background:transparent!important}
        </style>
        <script src="/assets/i18n.js" defer>
        </script>
        <script src="/assets/ui.js" defer>
        </script>
        <script src="/assets/mobile-nav.js?v=3" defer>
        </script>
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg 
            xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' 
            fill='%230b3049'/%3E%3Cpath d='M11 41 53 13 38 52 31 37Z' fill='%23ffbe55'/%3E%3C/svg%3E">
        @include('shared.layouts.assets')
    </head><body{!! $isAdmin ? ' class="admin-page"' : ' class="public-site"' !!}>
    <div class="wijha-loader" role="status" aria-live="polite">
        <div class="wijha-loader-inner">
            <div class="wijha-loader-art" aria-hidden="true">
                <span class="wijha-loader-mark">
                    <svg viewBox="0 0 48 48">
                        <path d="M8 30 39 8 29 40 23 26Z"/>
                        <circle cx="15" cy="13" r="2"/>
                    </svg>
                </span>
            </div>
            <strong data-loader-label>{!! $lang === 'en' ? 'Preparing your journey…' : 'بنجهّز رحلتك…' !!}
            </strong>
            <span class="wijha-loader-track" aria-hidden="true">
            </span>
        </div>
    </div>
    <a class="skip-link" 
        href="#main-content">{!! $lang === 'en' ? 'Skip to content' : 'تجاوز إلى المحتوى' !!}
    </a>
    @yield('header')
    <main id="main-content">
        @yield('content')
    </main>
    @yield('footer')
    <script src="/assets/checkout-phone.js?v=20261207-checkout-traveler-categories-v1" defer>
    </script>
    <script src="/assets/admin-time-picker.js?v=6">
    </script>
    @include('shared.layouts.theme')
</body>
</html>
