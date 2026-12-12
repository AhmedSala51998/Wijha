{{-- @preserve-markup --}}
<span>{{ $best["room"]["name"] }}
</span>
<span>{!! $best["room"]["breakfast"] ? "الإفطار مشمول" : "بدون إفطار" !!}
</span>
</div>
</div>
<div class="hotel-card-price">
    <div class="hotel-price-heading">
        <span class="hotel-price-icon" aria-hidden="true">ر.س</span>
        <small>{!! $stay ? $siteContextService->h($stay["nights"]) . " ليلة · " .
            $siteContextService->h($stay["rooms"]) . " غرفة" : "السعر يبدأ من" !!}</small>
    </div>
    <div class="hotel-price-total">
        <strong>{!! $travelBookingService->money($best["quote"]["total"]) !!}</strong>
        @if($stay)
            <small>شامل الضرائب والرسوم</small>
        @else
            <small>للغرفة الواحدة · لليلة</small>
        @endif
    </div>
    <a class="btn secondary" href="{{ route('site.offer', $params, false) }}">عرض الغرف
        <span aria-hidden="true">←</span>
    </a>
</div>
</article>
