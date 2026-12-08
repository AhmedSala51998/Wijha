{{-- @preserve-markup --}}
<form method="post" 
    action="{{ route('site.booking_service_accept', request()->query()) }}">{!! $bookingLifecycleService->formToken((int) $r["id"]) !!}
    <button class="btn">{!! $bookingLifecycleService->text('travel.accept_quote') !!}
    </button>
</form>
