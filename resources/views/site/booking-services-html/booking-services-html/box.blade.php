{{-- @preserve-markup --}}
<section class="box booking-service-panel">
    <div class="booking-service-heading">
        <span class="booking-service-heading-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M5 4.75h14A1.25 1.25 0 0 1 20.25 6v14l-8.25-4-8.25 4V6A1.25 1.25 0 0 1 5 4.75Z"/>
                <path d="M8 8h8M8 11.5h6"/>
            </svg>
        </span>
        <div>
            <span 
                class="booking-service-eyebrow">{!! 
                $bookingLifecycleService->text('travel.manage_your_booking') !!}
            </span>
            <h2>{!! $bookingLifecycleService->text('travel.booking_services') !!}
            </h2>
        </div>
    </div>
