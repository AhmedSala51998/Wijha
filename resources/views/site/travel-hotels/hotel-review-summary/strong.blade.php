{{-- @preserve-markup --}}
<p>{!! $bookingLifecycleService->text('travel.guest_rating') !!}: 
    <strong>{!! number_format((float) $stats["average"], 1) !!}/5
    </strong> · {!! (int) $stats["total"] !!} {!! $bookingLifecycleService->text('travel.reviews') !!}
</p>
