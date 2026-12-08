{{-- @preserve-markup --}}
<a class="admin-horizontal-row" href="{{ $href }}" 
    title="{{ $english ? $period['label'].' · Demo-paid total: ' : $period['label'].' · إجمالي المدفوع تجريبيًا: ' }}{!! $travelBookingService->money($period['paid']) !!} · {{ $period['paid_count'] }} {{ $english ? 'bookings' : 'حجوزات' }}">
    <span>{{ $period['label'] }}
    </span>
    <span class="admin-horizontal-track">
        <i style="--chart-width:{!! $width !!}%">
        </i>
    </span>
    <strong>{!! $travelBookingService->money($period['paid']) !!}
    </strong>
</a>
