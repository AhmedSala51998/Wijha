{{-- @preserve-markup --}}
<section class="shell section narrow">
    <div class="box">
        <div class="eyebrow dark">ابدأ معنا
        </div>
        <h1>إنشاء حساب
        </h1>
        @if($msg)
            <div class="error" role="alert">{{ $msg }}
            </div>
        @endif()
        <form method="post" action="/signup">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <div class="form-grid">
                <label>الاسم الكامل
                    <input name="name" required minlength="2" maxlength="150" autocomplete="name">
                </label>
                <label>البريد الإلكتروني
                    <input name="email" type="email" required autocomplete="email">
                </label>
                <label>كلمة المرور (١٢ حرفًا على الأقل)
                    <span class="login-password-field">
                        <input id="register-password" name="password" type="password" required minlength="12"
                            autocomplete="new-password">
                        <button class="login-password-toggle" type="button" data-password-toggle="register-password"
                            aria-label="إظهار كلمة المرور" aria-pressed="false" title="إظهار كلمة المرور">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>
                            </svg>
                        </button>
                    </span>
                </label>
                <label>تأكيد كلمة المرور
                    <span class="login-password-field">
                        <input id="register-password-confirm" name="confirm" type="password" required autocomplete="new-password">
                        <button class="login-password-toggle" type="button" data-password-toggle="register-password-confirm"
                            aria-label="إظهار كلمة المرور" aria-pressed="false" title="إظهار كلمة المرور">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>
                            </svg>
                        </button>
                    </span>
                </label>
            </div>
            <button class="btn">إنشاء الحساب
            </button>
        </form>
        <p>لديك حساب؟ 
            <a class="text-link" href="/login">تسجيل الدخول
            </a>
        </p>
    </div>
</section>
<script>
(() => {
    const english = document.documentElement.lang.toLowerCase().startsWith('en');
    const labels = english
        ? { show: 'Show password', hide: 'Hide password' }
        : { show: 'إظهار كلمة المرور', hide: 'إخفاء كلمة المرور' };
    const eye = '<path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>';
    const eyeOff = '<path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15.7 15.7 0 0 1-3.1 3.5M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1.1 0 2.1-.2 3-.5M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>';

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const field = document.getElementById(button.dataset.passwordToggle);
        if (!field) return;
        button.addEventListener('click', () => {
            const visible = field.type === 'password';
            field.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? labels.hide : labels.show);
            button.title = visible ? labels.hide : labels.show;
            button.querySelector('svg').innerHTML = visible ? eyeOff : eye;
            field.focus({ preventScroll: true });
        });
    });
})();
</script>
