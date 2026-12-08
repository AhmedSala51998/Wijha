{{-- @preserve-markup --}}
<article class="support-message {!! $message['sender'] === 'staff' ? 'is-staff' : '' !!}">
    <strong>{!! $message['sender'] === 'staff' ? $bookingLifecycleService->text('travel.support_team') : 
        $bookingLifecycleService->text('travel.customer') !!}
    </strong>
    <time>{{ $message['created_at'] }}
    </time>
    <p>{!! nl2br($siteContextService->h($message['body'])) !!}
    </p>
</article>
