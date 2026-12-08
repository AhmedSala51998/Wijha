{{-- @preserve-markup --}}
<article class="note booking-service-record">
    <div class="booking-service-record-head">
        <strong>{{ $bookingLifecycleService->bookingServiceLabel($r["service_type"]) . " · " . 
            $bookingLifecycleService->bookingServiceLabel($r["status"]) }}
        </strong>
        <time dir="ltr">{{ $r["created_at"] }}
        </time>
    </div>
    <div class="booking-service-record-facts">
        <span>
            <small>{!! $bookingLifecycleService->text('travel.fee') !!}
            </small>
            <strong>{!! $travelBookingService->money($r["fee"]) !!}
            </strong>
        </span>
        <span>
            <small>{!! $bookingLifecycleService->text('travel.demo_refund') !!}
            </small>
            <strong>{!! $travelBookingService->money($r["refund_amount"]) !!}
            </strong>
        </span>
        <span>
            <small>{!! $bookingLifecycleService->text('travel.price_difference') !!}
            </small>
            <strong>{!! $travelBookingService->money($difference) !!}
            </strong>
        </span>
        <span>
            <small>{!! $bookingLifecycleService->text('travel.new_total') !!}
            </small>
            <strong>{!! $travelBookingService->money($r["quoted_total"]) !!}
            </strong>
        </span>
    </div>
