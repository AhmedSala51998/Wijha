{{-- @preserve-markup --}}
@php($isEnglish = request()->query('lang', $siteContextService->currentLanguage()) === 'en')
<article class="admin-notification-card{{ request()->query('lang', $siteContextService->currentLanguage()) === 'en' ? ' is-english' : '' }}">
    <div class="admin-notification-card-top">
        <span class="admin-notification-kind">{!! $adminToolsService->adminIcon('mail') !!}
            <strong>{{ $eventLabel }}
            </strong>
        </span>
        <span class="admin-notification-status {{ $statusClass }}">{{ $statusLabel }}
        </span>
    </div>
    <h3>{{ $isEnglish ? $eventLabel : $r['subject'] }}
    </h3>
    <div class="admin-notification-details">
        <span>
            <small>{{ $isEnglish ? 'Email' : 'البريد' }}
            </small>
            <strong>{{ $r['email'] }}
            </strong>
        </span>
        <span>
            <small>{{ $isEnglish ? 'Booking number' : 'رقم الحجز' }}
            </small>
            <strong>{{ $r['reference_code'] ?: '—' }}
            </strong>
        </span>
        <span>
            <small>{{ $isEnglish ? 'Attempts' : 'المحاولات' }}
            </small>
            <strong>{{ $r['attempts'] }} {{ $isEnglish ? 'of 5' : 'من 5' }}
            </strong>
        </span>
        <span>
            <small>{{ $isEnglish ? 'Date added' : 'تاريخ الإضافة' }}
            </small>
            <strong>{{ $r['created_at'] }}
            </strong>
        </span>
    </div>
    @if($r['last_error'])
        <p class="admin-notification-error">
            <strong>{{ $isEnglish ? 'Last error:' : 'سبب التعثر:' }}
            </strong> {{ $r['last_error'] }}
        </p>
    @endif()
    @if($status !== 'sent')
        <form method="post" 
            class="admin-notification-action" action="{{ route('admin.action.notification_retry', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm((int) 
            $r['id']) !!}
            <button class="btn secondary">{!! $adminToolsService->adminIcon('retry') !!} {{ $isEnglish ? 'Retry' : 'إعادة المحاولة' }}
            </button>
        </form>
    @else()
        <p 
            class="admin-notification-sent">{{ $isEnglish ? 'Sent' : 'تم الإرسال' }}{!! $r['sent_at'] ? ' · ' . 
            $siteContextService->h($r['sent_at']) : '' !!}
        </p>
    @endif()
</article>
