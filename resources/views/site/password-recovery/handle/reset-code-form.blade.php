{{-- @preserve-markup --}}
<form id="reset-code-form" method="post" 
    action="{{ $siteContextService->url('/verify-reset') }}">{!! $hidden !!}
    <label id="code-label">{{ $tr('رمز التحقق', 'Verification code') }}
    </label>
    <div class="reset-digit-group" role="group" aria-labelledby="code-label" dir="ltr">
        @for($digit = 1; $digit <= 6; $digit++)
            @include('site.password-recovery.handle.reset-digit')
        @endfor()
    </div>
    <input type="hidden" name="code" id="reset-combined-code">
    <noscript>
        <label>{{ $tr('أدخل الرمز كاملًا', 'Enter the full code') }}
            <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" 
                maxlength="6" required>
        </label>
    </noscript>
    <p class="reset-code-error" 
        role="alert" hidden>{{ $tr('أدخل الأرقام الستة للمتابعة.', 'Enter all six digits to continue.') }}
    </p>
    <button class="btn full">{{ $tr('تحقق من الرمز', 'Verify code') }} ←
    </button>
</form>
<form method="post" action="{{ $siteContextService->url('/resend-reset') }}" 
    class="reset-resend" data-ready-at="{{ $readyAt }}">{!! $hidden !!}
    <button type="submit" class="reset-resend-button" disabled>{{ $tr('إعادة إرسال الرمز', 'Resend code') }}
    </button>
    <span class="reset-countdown" role="timer" aria-live="off">
    </span>
</form>
<script src="/assets/reset-timer.js" defer>
</script>
<script src="/assets/reset-code.js" defer>
</script>
