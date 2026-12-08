{{-- @preserve-markup --}}
{!! $opening !!}
@if($message)
    <p class="loyalty-flash" role="status">{{ $message }}</p>
@endif
<section class="loyalty-page" aria-labelledby="loyalty-title">
    <article class="loyalty-summary">
        <div class="loyalty-summary-copy">
            <span class="loyalty-eyebrow">{!! $bookingLifecycleService->serviceText('مكافآت رحلاتك', 'Rewards for your trips') !!}</span>
            <h2 id="loyalty-title">{!! $bookingLifecycleService->serviceText('نقاط الولاء', 'Loyalty points') !!}</h2>
            <p>{!! $bookingLifecycleService->serviceText('اكسب نقاطًا عند اكتمال حجزك، واستخدم رصيدك لتخفيض قيمة حجزك القادم.', 'Earn points when a booking is completed, then use your balance toward a future booking.') !!}</p>
        </div>
        <div class="loyalty-balance" aria-label="{!! $bookingLifecycleService->serviceText('رصيد النقاط', 'Points balance') !!}">
            <span>{!! $bookingLifecycleService->serviceText('رصيدك الحالي', 'Your current balance') !!}</span>
            <strong>{{ number_format((int) $balance) }}</strong>
            <small>{!! $bookingLifecycleService->serviceText('نقطة', 'points') !!}</small>
        </div>
    </article>

    <div class="loyalty-section-heading">
        <div>
            <h3>{!! $bookingLifecycleService->serviceText('سجل النقاط', 'Points activity') !!}</h3>
            <p>{!! $bookingLifecycleService->serviceText('تفاصيل النقاط المكتسبة والمستخدمة على حسابك.', 'Points earned and redeemed on your account.') !!}</p>
        </div>
        <span class="loyalty-entry-count">{{ $entries->count() }} {!! $bookingLifecycleService->serviceText('عملية', 'entries') !!}</span>
    </div>

    @if($entries->isEmpty())
        <article class="loyalty-empty">
            <span class="loyalty-empty-icon" aria-hidden="true">★</span>
            <h3>{!! $bookingLifecycleService->serviceText('لا توجد حركات نقاط حتى الآن', 'No points activity yet') !!}</h3>
            <p>{!! $bookingLifecycleService->serviceText('ستظهر هنا النقاط المكتسبة بعد اكتمال الحجز، وأي نقاط تستخدمها في حجز جديد.', 'Points earned after a completed booking and points used on a new booking will appear here.') !!}</p>
        </article>
    @else
        <div class="loyalty-ledger">
            @foreach($entries as $entry)
                <article class="loyalty-entry">
                    <span class="loyalty-entry-icon {{ $entry->is_positive ? 'is-earned' : 'is-used' }}" aria-hidden="true">{{ $entry->is_positive ? '+' : '−' }}</span>
                    <div class="loyalty-entry-info">
                        <strong>{{ $entry->display_details }}</strong>
                        <time datetime="{{ $entry->created_at }}" dir="ltr">{{ $entry->created_at }}</time>
                    </div>
                    <strong class="loyalty-entry-points {{ $entry->is_positive ? 'is-earned' : 'is-used' }}" dir="ltr">{{ $entry->is_positive ? '+' : '' }}{{ number_format((int) $entry->points) }} {!! $bookingLifecycleService->serviceText('نقطة', 'pts') !!}</strong>
                </article>
            @endforeach
        </div>
    @endif

    <p class="loyalty-settings-note">{!! $bookingLifecycleService->serviceText('معدل اكتساب النقاط وقيمتها عند الاستبدال يحددهما إعداد الولاء في الإدارة.', 'Earning and redemption rates are configured in the admin loyalty settings.') !!}</p>
</section>
@include('site.account-ui.account-shell-close.script')
