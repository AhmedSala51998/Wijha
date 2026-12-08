{{-- @preserve-markup --}}
<form method="post" action="{{ $siteContextService->url('/send-reset') }}">{!! $hidden !!}
    <label>{{ $tr('البريد الإلكتروني', 'Email address') }}
        <input type="email" name="email" required maxlength="190" autocomplete="email" 
            placeholder="name@example.com">
    </label>
    <button class="btn full">{{ $tr('أرسل رمز التحقق', 'Send verification code') }} ←
    </button>
</form>
