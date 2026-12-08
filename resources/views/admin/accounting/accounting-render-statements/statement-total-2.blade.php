{{-- @preserve-markup --}}
<div class="statement-total">
    <span>إجمالي المصروفات
    </span>
    <strong>{!! $travelBookingService->money($expense) !!}
    </strong>
</div>
<div class="statement-net">
    <span>{!! $revenue - $expense >= 0 ? 'صافي الربح' : 'صافي الخسارة' !!}
    </span>
    <strong>{!! $travelBookingService->money(abs($revenue - $expense)) !!}
    </strong>
</div>
</div>
</div>
