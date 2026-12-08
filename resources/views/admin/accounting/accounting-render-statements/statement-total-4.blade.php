{{-- @preserve-markup --}}
<div>
    <span>الأرباح المبقاة حتى التاريخ المحدد
    </span>
    <strong>{!! $travelBookingService->money($retained) !!}
    </strong>
</div>
<div class="statement-total">
    <span>إجمالي الالتزامات وحقوق الملكية
    </span>
    <strong>{!! $travelBookingService->money($liabilities + $equity + $retained) !!}
    </strong>
</div>
</div>
<p 
    class="statement-check">فرق التوازن: {!! $travelBookingService->money($assets - $liabilities - $equity 
    - $retained) !!}
</p>
</div>
</div>
