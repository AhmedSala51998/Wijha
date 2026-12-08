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
                    <input name="password" type="password" required minlength="12" 
                        autocomplete="new-password">
                </label>
                <label>تأكيد كلمة المرور
                    <input name="confirm" type="password" required autocomplete="new-password">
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
