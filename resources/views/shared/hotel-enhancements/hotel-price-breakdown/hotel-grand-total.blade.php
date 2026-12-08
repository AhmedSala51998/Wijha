{{-- @preserve-markup --}}
@include('shared.hotel-enhancements.hotel-price-breakdown.html', ['sections' => $bodySections])
<p class="hotel-grand-total">
    <span>الإجمالي النهائي
    </span>
    <strong>{!! $travelBookingService->money($quote["total"]) !!}
    </strong>
</p>
</div>
</details>
