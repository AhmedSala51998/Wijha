{{-- @preserve-markup --}}
<article class="box">
    <strong>{{ $r["title"] }}
    </strong>
    <p>{{ $r["travel_date"] }} · {!! $travelBookingService->money($r["target_price"]) !!}
    </p>
    <form method="post" action="{{ route('site.alert_delete', request()->query()) }}">{!! $bookingLifecycleService->formToken((int) $r["id"]) !!}
        <button class="btn secondary">{!! $bookingLifecycleService->text('travel.delete_alert') !!}
        </button>
    </form>
</article>
