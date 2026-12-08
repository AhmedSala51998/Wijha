{{-- @preserve-markup --}}
<!doctype html>
<html lang="{!! $en ? 'en' : 'ar' !!}" dir="{!! $en ? 'ltr' : 'rtl' !!}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <title>{!! $en ? 'Request error | Wijha' : 'تعذر إتمام الطلب | وجهة' !!}</title>
        <script>
            try {
                document.documentElement.dataset.theme = localStorage.getItem('wijha-theme') === 'dark'
                    ? 'dark' : 'light';
            } catch (e) {
                document.documentElement.dataset.theme = 'light';
            }
        </script>
        <style>
            *{box-sizing:border-box}
            :root{color-scheme:light;--error-bg:#f2f7f9;--error-card:#fff;--error-ink:#173b50;
                --error-muted:#607d8e;--error-line:#d8e5eb;--error-soft:#f5f9fa;--error-accent:#0b6682;
                --error-accent-ink:#fff;--error-shadow:0 24px 75px #143b5014;--error-gold:#ffbd55}
            :root[data-theme="dark"]{color-scheme:dark;--error-bg:#0b1f2c;--error-card:#112f40;
                --error-ink:#eef6f8;--error-muted:#b5c9d3;--error-line:#355668;--error-soft:#17394b;
                --error-accent:#ffbd55;--error-accent-ink:#17354a;--error-shadow:0 24px 75px #0005}
            html,body{margin:0;min-height:100%;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
            body{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--error-bg);
                color:var(--error-ink);transition:background .2s,color .2s}
            .site-error-shell{width:min(100%,650px)}
            .site-error-brand{display:flex;align-items:center;gap:12px;margin:0 0 18px;color:var(--error-ink);
                font-size:19px;font-weight:850;text-decoration:none}
            .site-error-mark{display:grid;place-items:center;width:46px;height:46px;border-radius:15px;
                background:var(--error-gold);color:#17354a;box-shadow:0 7px 20px #ce8d302b}
            .site-error-mark svg{width:25px;height:25px;fill:currentColor}
            .site-error-brand small{display:block;margin-top:2px;color:var(--error-muted);font-size:11px;
                font-weight:650}
            .site-error-card{padding:clamp(24px,5vw,42px);border:1px solid var(--error-line);
                border-radius:25px;background:var(--error-card);box-shadow:var(--error-shadow)}
            .site-error-symbol{display:grid;place-items:center;width:54px;height:54px;margin-bottom:20px;
                border:1px solid #e7b0aa;border-radius:17px;background:#fff2f0;color:#bb4a42}
            .site-error-symbol svg{width:27px;height:27px;fill:none;stroke:currentColor;stroke-width:1.8;
                stroke-linecap:round;stroke-linejoin:round}
            .site-error-tag{display:inline-flex;align-items:center;gap:8px;padding:7px 11px;
                border:1px solid #eddbb7;border-radius:999px;background:#fff9ed;color:#805b1c;
                font-size:11px;font-weight:800}
            .site-error-tag i{width:7px;height:7px;border-radius:50%;background:#e4a43b}
            .site-error-card h1{margin:17px 0 9px;color:var(--error-ink);font-size:clamp(25px,4vw,34px);
                line-height:1.35}
            .site-error-message{margin:0;color:var(--error-muted);font-size:15px;line-height:1.9}
            .site-error-reference{display:flex;align-items:center;justify-content:space-between;gap:12px;
                margin-top:23px;padding:14px 16px;border:1px solid var(--error-line);border-radius:14px;
                background:var(--error-soft);color:var(--error-muted);font-size:12px}
            .site-error-reference code{color:var(--error-ink);font:750 13px ui-monospace,monospace;direction:ltr}
            .site-error-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}
            .site-error-actions a,.site-error-actions button{display:inline-flex;align-items:center;
                justify-content:center;min-height:47px;padding:10px 18px;border:1px solid var(--error-line);
                border-radius:13px;background:var(--error-soft);color:var(--error-ink);font:inherit;
                font-size:13px;font-weight:800;text-decoration:none;cursor:pointer;transition:transform .15s,
                filter .15s}
            .site-error-actions .primary{border-color:var(--error-accent);background:var(--error-accent);
                color:var(--error-accent-ink)}
            .site-error-actions a:hover,.site-error-actions button:hover{filter:brightness(.97);transform:translateY(-1px)}
            .site-error-help{margin:19px 0 0;color:var(--error-muted);font-size:11px;line-height:1.75}
            :root[data-theme="dark"] .site-error-symbol{border-color:#713d43;background:#402b34;color:#ffaaa5}
            :root[data-theme="dark"] .site-error-tag{border-color:#675437;background:#392f21;color:#f5d08e}
            @media(max-width:520px){body{padding:18px}.site-error-brand{margin-inline-start:3px}
                .site-error-card{border-radius:20px}.site-error-actions{display:grid;grid-template-columns:1fr}
                .site-error-actions a,.site-error-actions button{width:100%}}
        </style>
    </head>
    <body>
        <main class="site-error-shell">
            <a class="site-error-brand" href="{!! htmlspecialchars($base . '/', ENT_QUOTES, 'UTF-8') !!}">
                <span class="site-error-mark" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><path d="M8 30 39 8 29 40 23 26Z"/><circle cx="15" cy="13" r="2"/></svg>
                </span>
                <span>{!! $en ? 'Wijha' : 'وجهة' !!}
                    <small>{!! $en ? 'TRAVEL WITH CONFIDENCE' : 'رحلتك تبدأ من وجهة' !!}</small>
                </span>
            </a>
            <section class="site-error-card" role="alert" aria-labelledby="site-error-title">
                <div class="site-error-symbol" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 8v5m0 3h.01"/><path d="M10.3 3.9 2.7 17a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                </div>
                <span class="site-error-tag"><i></i>{!! $en ? 'REQUEST INTERRUPTED' : 'تعذر إتمام الطلب' !!}</span>
                <h1 id="site-error-title">{!! $en ? 'We could not complete your request' : 'تعذر إكمال طلبك الآن' !!}</h1>
                <p class="site-error-message">{{ __('request_errors.publicMessage', [], $en ? 'en' : 'ar') }}</p>
                <div class="site-error-reference">
                    <span>{!! $en ? 'Error reference number' : 'رقم متابعة الخطأ' !!}</span>
                    <code>{{ $ref }}</code>
                </div>
                <div class="site-error-actions">
                    <a class="primary" href="{!! htmlspecialchars($base . '/', ENT_QUOTES, 'UTF-8') !!}">{!! $en ? 'Go to homepage' : 'العودة للرئيسية' !!}</a>
                    <button type="button" data-error-theme>{!! $en ? 'Switch theme' : 'تغيير المظهر' !!}</button>
                </div>
                <p class="site-error-help">{!! $en ? 'If the problem continues, keep this reference number and contact support.' : 'إذا استمرت المشكلة، احتفظ برقم المتابعة وأرسله للدعم لمساعدتك.' !!}</p>
            </section>
        </main>
        <script>
            document.querySelector('[data-error-theme]')?.addEventListener('click', () => {
                const root = document.documentElement;
                root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
                try { localStorage.setItem('wijha-theme', root.dataset.theme); } catch (e) {}
            });
        </script>
    </body>
</html>
