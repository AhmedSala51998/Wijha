{{-- @preserve-markup --}}
<!doctype html>
<html lang="{!! $en ? 'en' : 'ar' !!}" dir="{!! $en ? 'ltr' : 'rtl' !!}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>{{ __('request_errors.heading', [], $en ? 'en' : 'ar') }} | Wijha Admin
        </title>
        <style>{!! "\n  " 
            !!}*{box-sizing:border-box}html,body{margin:0;min-height:100%;font-family:system-ui,
            -apple-system,"Segoe 
            UI",sans-serif}body{min-height:100vh;display:grid;place-items:center;padding:28px;
            background:#f3f7f9;color:#17384b}.admin-error-shell{width:min(100%,650px)}
            .admin-error-brand{display:flex;align-items:center;gap:11px;margin:0 0 
            18px;font-weight:850;font-size:18px;color:#17384b}.admin-error-brand 
            small{display:block;margin-top:2px;color:#6e8794;font-size:11px;font-weight:600}
            .admin-error-mark{display:grid;place-items:center;width:42px;height:42px;border-radius:14px;
            background:#ffbd55;color:#0c3045}.admin-error-mark 
            svg{width:26px;height:26px;fill:currentColor}.admin-error-card{padding:clamp(24px,5vw,42px);
            border:1px solid #d7e4e9;border-radius:24px;background:#fff;box-shadow:0 24px 70px 
            #173b4d12}.admin-error-tag{display:inline-flex;align-items:center;gap:7px;padding:7px 
            11px;border:1px solid 
            #eed9ad;border-radius:999px;background:#fff9ec;color:#87601a;font-size:11px;font-weight:800}
            .admin-error-tag 
            i{width:7px;height:7px;border-radius:50%;background:#e6a431}.admin-error-card 
            h1{margin:18px 0 
            9px;color:#17384b;font-size:clamp(24px,4vw,32px);line-height:1.35}.admin-error-card>p{
            margin:0;color:#607b8a;font-size:14px;line-height:1.9}.admin-error-reference{display:flex;
            align-items:center;justify-content:space-between;gap:12px;margin-top:22px;padding:13px 
            15px;border:1px solid 
            #e1eaee;border-radius:13px;background:#f7fafb;color:#607b8a;font-size:12px}
            .admin-error-reference code{color:#17384b;font:750 13px 
            ui-monospace,monospace;direction:ltr}.admin-error-actions{display:flex;gap:10px;
            flex-wrap:wrap;margin-top:22px}.admin-error-actions 
            a{display:inline-flex;align-items:center;justify-content:center;min-height:46px;
            padding:10px 17px;border:1px solid 
            #d3e0e6;border-radius:12px;color:#28596e;text-decoration:none;font-size:13px;
            font-weight:800}.admin-error-actions 
            a.primary{border-color:#ffbd55;background:#ffbd55;color:#17384b}.admin-error-actions 
            a:hover{filter:brightness(.98);transform:translateY(-1px)}.admin-error-help{margin-top:18px;
            color:#81949e;font-size:11px;line-height:1.7}@media(max-width:520px){body{padding:18px}
            .admin-error-brand{margin-inline-start:4px}.admin-error-card{border-radius:19px}
            .admin-error-actions{display:grid;grid-template-columns:1fr}.admin-error-actions 
            a{width:100%}}{!! "\n  " !!}@media(prefers-color-scheme:dark){html[data-theme="light"] 
            body{background:#0c202d;color:#eaf3f7}.admin-error-brand,html[data-theme="light"] 
            .admin-error-card h1{color:#edf5f8}.admin-error-brand small,html[data-theme="light"] 
            .admin-error-card>p,html[data-theme="light"] 
            .admin-error-help{color:#b5c9d3}.admin-error-card{background:#122f40;border-color:#365466;
            box-shadow:0 24px 70px 
            #0003}.admin-error-reference{background:#17394b;border-color:#365466;color:#bed0d8}
            .admin-error-reference code{color:#f2f7f9}.admin-error-actions 
            a{background:#17394b;border-color:#426477;color:#ecf4f7}}{!! "\n  " !!}
        </style>
    </head>
    <body>
        <main class="admin-error-shell">
            <div class="admin-error-brand">
                <span class="admin-error-mark" aria-hidden="true">
                    <svg viewBox="0 0 48 48">
                        <path d="M8 30 39 8 29 40 23 26Z"/>
                        <circle cx="15" cy="13" r="2"/>
                    </svg>
                </span>
                <span>{!! $en ? 'Wijha' : 'وجهة' !!} 
                    <small>{!! $en ? 'ADMINISTRATION' : 'بوابة الإدارة' !!}
                    </small>
                </span>
            </div>
            <section class="admin-error-card" role="alert">
                <span class="admin-error-tag">
                    <i>
                    </i>{{ __('request_errors.label', [], $en ? 'en' : 'ar') }}
                </span>
                <h1>{{ __('request_errors.heading', [], $en ? 'en' : 'ar') }}
                </h1>
                <p>{{ __($tab === 'hotels' ? 'request_errors.hotel' : 'request_errors.detail', [], $en ? 'en' : 'ar') }}
                </p>
                <div class="admin-error-reference">
                    <span>{{ __('request_errors.refLabel', [], $en ? 'en' : 'ar') }}
                    </span>
                    <code>{{ $ref }}
                    </code>
                </div>
                <div class="admin-error-actions">
                    <a class="primary" href="{{ $base }}/admin/{{ $tab !== '' ? rawurlencode($tab) : 'dashboard' }}">
                        {{ $en ? 'Try again' : 'إعادة المحاولة' }}
                    </a>
                    <a class="secondary" href="{{ $base }}/admin/dashboard">
                        {{ $en ? 'Admin dashboard' : 'لوحة الإدارة' }}
                    </a>
                </div>
                <div 
                    class="admin-error-help">{!! $en ? 'If the issue continues, send the reference 
                    number to support.' : 'إذا استمرت المشكلة، أرسل رقم المتابعة للدعم لمساعدتك.' !!}
                </div>
            </section>
        </main>
    </body>
</html>
