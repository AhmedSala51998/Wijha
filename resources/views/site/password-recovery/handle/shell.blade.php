{{-- @preserve-markup --}}
<section class="shell section reset-page">
    <div class="reset-layout">
        <div class="reset-intro">
            <span class="reset-spark">✦
            </span>
            <span class="eyebrow">{!! $tr('حسابك في وجهة', 'Your Wijha account') !!}
            </span>
            <h1>{{ $title }}
            </h1>
            <p>{{ $description }}
            </p>
            <div class="reset-steps">
                <span 
                    class="{!! $step === 'email' ? 'selected' : '' !!}">01 · {!! $tr('البريد', 'Email') !!}
                </span>
                <span class="{!! $step === 'code' ? 'selected' : '' !!}">02 · {!! $tr('الرمز', 'Code') !!}
                </span>
                <span 
                    class="{!! $step === 'password' ? 'selected' : '' !!}">03 · {!! $tr('كلمة المرور', 
                    'Password') !!}
                </span>
            </div>
        </div>
        <div class="reset-card">
            <span class="reset-mark">
                <svg viewBox="0 0 48 48" aria-hidden="true">
                    <path d="M8 30 39 8 29 40 23 26Z"/>
                    <circle cx="15" cy="13" r="2"/>
                </svg>
            </span>
            <strong class="reset-brand">{!! $tr('وجهة', 'Wijha') !!}
            </strong>
            <h2>{{ $title }}
            </h2>
            @if($error)
                <div class="error" role="alert">{{ $error }}
                </div>
            @endif(){!! $form !!}
            <a class="reset-back" 
                href="/login">← {!! $tr('العودة لتسجيل الدخول', 'Back to sign in') !!}
            </a>
        </div>
    </div>
</section>
