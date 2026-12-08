{!! $opening !!}
@if($message)
    <p role="status">{{ $message }}</p>
@endif
<div class="notification-list">
    @forelse($notices as $notice)
        <article class="box notification-card">
            <span class="notification-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/>
                </svg>
            </span>
            <div class="notification-content">
                <h2>{{ $notice['subject'] }}
                </h2>
                <p>{!! nl2br(e($notice['body'])) !!}
                </p>
                <time class="notification-time" datetime="{{ $notice['created']->format(DATE_ATOM) }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                    <span dir="ltr">{{ $notice['created']->format('Y/m/d · H:i') }}
                    </span>
                </time>
            </div>
        </article>
    @empty
        <div 
            class="box notification-empty">{!! 
            $bookingLifecycleService->text('travel.no_notifications_yet_your_booking_updates_will_appear_here') !!}
        </div>
    @endforelse
</div>
@include('site.account-ui.account-shell-close.script')
