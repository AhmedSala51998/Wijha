{{-- @preserve-markup --}}
<article class="box">
    <p>{{ $r["rating"] . "/5 · " . $r["review_text"] . " · " . $r["status"] }}
    </p>
    <form method="post" action="{{ route('admin.action.hotel_review_moderation', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm((int) $r["id"]) !!}
        <button class="btn" name="status" value="published">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Publish' : 'نشر' }}
        </button>
        <button class="btn secondary" name="status" value="rejected">{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Reject' : 'رفض' }}
        </button>
    </form>
</article>
