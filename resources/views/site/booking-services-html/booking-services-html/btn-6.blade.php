{{-- @preserve-markup --}}
<form method="post" 
    action="{{ route('site.booking_service_withdraw', request()->query()) }}">{!! $bookingLifecycleService->formToken((int) $r["id"]) !!}
    <button class="btn secondary">{!! $bookingLifecycleService->text('travel.withdraw_request') !!}
    </button>
</form>
