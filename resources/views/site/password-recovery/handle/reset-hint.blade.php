{{-- @preserve-markup --}}
<form method="post" action="{{ $siteContextService->url('/save-reset') }}">{!! $hidden !!}
    <label>{{ $tr('كلمة المرور الجديدة', 'New password') }}
        <input type="password" name="password" required minlength="12" maxlength="72" 
            autocomplete="new-password">
    </label>
    <label>{{ $tr('تأكيد كلمة المرور', 'Confirm password') }}
        <input type="password" name="confirm" required minlength="12" maxlength="72" 
            autocomplete="new-password">
    </label>
    <p 
        class="reset-hint">{{ $tr('١٢ حرفًا على الأقل، تتضمن حرفًا ورقمًا.', 'At least 12 characters, 
        including a letter and a number.') }}
    </p>
    <button class="btn full">{{ $tr('حفظ كلمة المرور', 'Save new password') }} ←
    </button>
</form>
