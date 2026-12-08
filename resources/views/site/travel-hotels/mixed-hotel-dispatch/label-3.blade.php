{{-- @preserve-markup --}}
<label>{!! $bookingLifecycleService->text('travel.guest_name') !!} {!! $n + 1 !!}
    <input name="passenger_name[]" required minlength="2">
</label>
