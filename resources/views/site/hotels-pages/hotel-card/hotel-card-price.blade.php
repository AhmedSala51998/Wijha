{{-- @preserve-markup --}}
<span>{{ $best["room"]["name"] }}
</span>
<span>{!! $best["room"]["breakfast"] ? "الإفطار مشمول" : "بدون إفطار" !!}
</span>
</div>
</div>
<div class="hotel-card-price">
    <small>{!! $stay ? $siteContextService->h($stay["nights"]) . " ليلة · " . 
        $siteContextService->h($stay["rooms"]) . " غرفة" : "من / غرفة / ليلة" !!}
    </small>
    <strong>{!! $travelBookingService->money($best["quote"]["total"]) !!}
    </strong>{!! $stay ? "
    <small>شامل الضرائب والرسوم
    </small>" : "" !!}
    <a class="btn secondary" href="{{ route('site.offer', $params, false) }}">عرض الغرف
    </a>
</div>
</article>
