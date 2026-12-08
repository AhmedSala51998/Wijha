{{-- @preserve-markup --}}
<label>{{ $bookingLifecycleService->serviceText(...$label) }}
    <input required {!! $key === "contact_email" ? 'type="email"' : "" !!} maxlength="150" 
        name="{!! $key !!}" 
        value="{{ $key === "contact_name" ? $travelBookingService->user()["name"] : ($key === 
        "contact_email" ? $travelBookingService->user()["email"] : "") }}">
</label>
