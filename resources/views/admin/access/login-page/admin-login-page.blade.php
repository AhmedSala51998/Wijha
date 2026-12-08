{{-- @preserve-markup --}}
@php($english = $siteContextService->currentLanguage() === 'en')
@php($loginError = $english ? match ($error) { 'كلمة المرور غير صحيحة' => 'The password is incorrect.', 'محاولات كثيرة. حاول بعد 15 دقيقة.' => 'Too many attempts. Try again in 15 minutes.', default => $error } : $error)
<section class="admin-login-page">
    <button type="button" class="admin-theme-toggle admin-login-theme" data-admin-theme-toggle 
        aria-label="{{ $english ? 'Toggle dark mode' : 'تفعيل الوضع الداكن' }}" aria-pressed="false">
        <span class="admin-theme-icon" aria-hidden="true">
            <svg class="theme-glyph moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.2 15.6A8.5 8.5 0 0 1 8.4 3.8 8.5 8.5 0 1 0 20.2 15.6Z"/>
            </svg>
            <svg class="theme-glyph sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="4"/>
                <path 
                    d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.5 1.5m11.2 11.2 1.5 1.5M19.1 4.9l-1.5 1.5M6.4 
                    17.6l-1.5 1.5"/>
            </svg>
        </span>
    </button>
    <a class="admin-login-brand" href="/admin/dashboard">
        <span class="admin-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <path d="M8 30 39 8 29 40 23 26Z"/>
                <circle cx="15" cy="13" r="2"/>
            </svg>
        </span>
        <span>
            <strong>{{ $english ? 'Wijha' : 'وجهة' }}
            </strong>
            <small>{{ $english ? 'Admin portal' : 'بوابة الإدارة' }}
            </small>
        </span>
    </a>
    <div class="admin-login-card">
        <div class="admin-login-emblem" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <path d="M8 30 39 8 29 40 23 26Z"/>
                <circle cx="15" cy="13" r="2"/>
            </svg>
        </div>
        <span class="admin-login-kicker">{{ $english ? 'Administration workspace' : 'مساحة العمل · الإدارة' }}
        </span>
        <h1>{{ $english ? 'Admin sign in' : 'تسجيل دخول الإدارة' }}
        </h1>
        <p class="admin-login-intro">{{ $english ? 'Enter your details to manage flights, hotels, and accounting.' : 'أدخل بياناتك للوصول إلى إدارة الرحلات والفنادق والحسابات.' }}
        </p>
        @if($error)
            <div class="error" role="alert">{{ $loginError }}
            </div>
        @endif()
        <form method="post" action="{{ route('portal.session', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <label>{{ $english ? 'Employee email address' : 'البريد الإلكتروني للموظف' }} 
                <small>{{ $english ? 'Leave blank to sign in as the primary administrator.' : 'اتركه فارغًا للدخول بحساب المدير الرئيسي' }}
                </small>
                <input type="email" name="email" autocomplete="username" placeholder="name@example.com">
            </label>
            <label>{{ $english ? 'Password' : 'كلمة المرور' }}
                <div class="admin-password-field">
                    <input id="admin-password" type="password" name="password" required 
                        autocomplete="current-password" placeholder="{{ $english ? 'Enter password' : 'أدخل كلمة المرور' }}">
                    <button type="button" data-password-toggle aria-label="{{ $english ? 'Show password' : 'إظهار كلمة المرور' }}">{{ $english ? 'Show' : 'إظهار' }}
                    </button>
                </div>
            </label>
            <button class="btn admin-login-submit"><span>{{ $english ? 'Secure sign in' : 'دخول آمن' }}</span> {!! $adminToolsService->adminIcon('chevron') !!}
            </button>
        </form>
        <div class="admin-login-session">
            <span class="admin-status-dot">
            </span>{{ $english ? 'Admin sessions are separate from customer sessions.' : 'جلسة الإدارة منفصلة عن جلسة العملاء في الموقع.' }}
        </div>
    </div>
    <div class="admin-login-foot">{{ $english ? 'Wijha · Manage flights and stays' : 'وجهة · إدارة الرحلات والإقامات' }}
    </div>
</section>
<script>(()=>{const 
    field=document.getElementById('admin-password'),button=document.querySelector('[data-password-toggle]');
    button.addEventListener('click',()=>{const 
    shown=field.type==='text';field.type=shown?'password':'text';button.textContent=shown?@json($siteContextService->currentLanguage() === 'en' ? 'Show' : 'إظهار'):@json($siteContextService->currentLanguage() === 'en' ? 'Hide' : 'إخفاء');
    button.setAttribute('aria-label',shown?@json($siteContextService->currentLanguage() === 'en' ? 'Show password' : 'إظهار كلمة المرور'):@json($siteContextService->currentLanguage() === 'en' ? 'Hide password' : 'إخفاء كلمة المرور'));});})();
</script>
