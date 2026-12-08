{{-- @preserve-markup --}}
<article class="admin-popular-card">
    <span class="admin-popular-rank">{!! str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) !!}
    </span>
    <div class="admin-popular-copy">
        <strong>{{ $row['title'] }}
        </strong>
        <span>{{ $row['bookings'] }} {!! (int) $row['bookings'] === 1 ? 'حجز' : 'حجوزات' !!}
        </span>
    </div>
    <strong class="admin-popular-amount">{!! $travelBookingService->money($row['amount']) !!}
    </strong>
</article>
