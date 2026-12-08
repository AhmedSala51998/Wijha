{{-- @preserve-markup --}}
<article class="hotel-room">
    <div class="hotel-room-main">
        <div class="hotel-room-title">
            <span class="hotel-room-eyebrow">تفاصيل الغرفة
            </span>
            <h3>{{ $r["name"] }}
            </h3>
        </div>
        <div class="hotel-room-facts">
            <p>حتى {{ $r["max_adults"] }} بالغ و{{ $r["max_children"] }} طفل لكل غرفة
            </p>
            <p>{!! $r["breakfast"] ? "الإفطار مشمول" : "بدون إفطار" !!} · {!! $r["refundable"] ? "قابل 
                للإلغاء حسب السياسة" : "غير قابل للاسترداد" !!}
            </p>
            <p>{{ $stay["nights"] }} ليلة × {{ $stay["rooms"] }} غرفة · متاح {{ $quote["available_rooms"] 
                }} غرفة
            </p>
        </div>{!! $hotelEnhancementsService->hotelRoomFeatures($r, $stay["date"]) !!}
    </div>
    <aside class="hotel-room-booking">
        <div class="hotel-room-price">
            <small>إجمالي سعر الإقامة
            </small>
            <strong>{!! $travelBookingService->money($quote["total"]) !!}
            </strong>
            <span>شامل الرسوم والضرائب
            </span>
        </div>{!! $hotelEnhancementsService->hotelPriceBreakdown($quote, $stay["rooms"]) !!}{!! 
            $hotelEnhancementsService->hotelNightlyDetails($quote, $stay["rooms"]) !!}
        <a class="btn" 
            href="{{ $siteContextService->url("/checkout", array_merge(["slug" => $travelBookingService->publicOfferSlug((int) $o["id"]), 
            "room_id" => $r["id"]], $hotelsService->hotelQueryStay($stay))) }}">احجز هذه الغرفة
        </a>
    </aside>
</article>
