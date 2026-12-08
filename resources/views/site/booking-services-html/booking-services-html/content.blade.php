{{-- @preserve-markup --}}
<p>{!! $bookingLifecycleService->text('travel.hold_expires') !!}{{ $b["hold_expires_at"] ?? "" }}
</p>
