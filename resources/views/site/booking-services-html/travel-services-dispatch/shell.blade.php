{{-- @preserve-markup --}}
<section class="shell section box">
    <p class="error" role="alert">{{ $e->getMessage() }}
    </p>
    <a href="/my">{!! $bookingLifecycleService->text('travel.my_bookings') !!}
    </a>
</section>
