{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<article class="account-booking-card">
    <div class="booking-card-top">
        <span 
            class="booking-kind">{!! $bookingLifecycleService->serviceText($kind ? 'إقامة فندقية' : 'رحلة 
            طيران', $kind ? 'Hotel stay' : 'Flight') !!}
        </span>
        <span class="booking-state state-{{ $status }}">{!! $label !!}
        </span>
    </div>
    <div class="booking-card-heading">
        <div>
            <h2>{{ $catalog->offer($b, 'title', false) }}
            </h2>
            <span class="booking-reference" dir="ltr">{{ $b['reference_code'] }}
            </span>
        </div>
        <strong class="booking-total">{!! $travelBookingService->money($b['total']) !!}
        </strong>
    </div>
    <div class="booking-card-info">
        <span>{!! $bookingLifecycleService->serviceText($kind ? 'تسجيل الوصول' : 'تاريخ السفر', $kind ? 
            'Check-in' : 'Travel date') !!} · {{ $b['travel_date'] }}
        </span>
        <span>{!! $bookingLifecycleService->text('travel.travelers_guests') !!} · {!! (int) $b['guests'] !!}
        </span>
    </div>
    <details class="booking-summary-toggle">
        <summary>{!! $bookingLifecycleService->text('travel.itinerary_and_services') !!}
        </summary>{!! $flightPlansService->accountBookingFlightSummary($b) !!}{!! 
            $hotelsService->bookedHotelSummary($b) !!}
    </details>
    <div class="booking-card-footer">
        <span 
            class="muted">{!! 
            $bookingLifecycleService->text('travel.keep_this_reference_to_track_your_booking') !!}
        </span>
        <a class="btn secondary" 
            href="{{ $siteContextService->url($status === 'pending_payment' ? '/payment' : '/confirmation', ['ref' => $b['reference_code']]) }}">{!! $bookingLifecycleService->serviceText($status === 
            'pending_payment' ? 'متابعة الدفع' : 'إدارة الحجز', $status === 'pending_payment' ? 'Continue 
            payment' : 'Manage booking') !!}
        </a>
    </div>
</article>
