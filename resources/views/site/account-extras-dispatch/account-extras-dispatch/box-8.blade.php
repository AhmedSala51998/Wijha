{{-- @preserve-markup --}}
<article class="box notification-card">
    <span class="notification-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/>
        </svg>
    </span>
    <div class="notification-content">
        <h2>{{ $subject[$index] ?? $subject[0] }}
        </h2>
        <p>{!! nl2br($siteContextService->h($body[$index] ?? $body[0])) !!}
        </p>
        <time class="notification-time" datetime="{{ $created->format(DATE_ATOM) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2"/>
            </svg>
            <span dir="ltr">{{ $created->format('Y/m/d · H:i') }}
            </span>
        </time>
    </div>
</article>
