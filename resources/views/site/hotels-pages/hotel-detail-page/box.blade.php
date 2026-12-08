{{-- @preserve-markup --}}
</div>
<div class="box hotel-policy">
    <h2>معلومات وسياسة الإقامة
    </h2>
    <p>تسجيل الوصول {{ $p["check_in_time"] }} · المغادرة {{ $p["check_out_time"] }}
    </p>
    <p>{!! nl2br($siteContextService->h($p["policies"] ?? "")) !!}
    </p>{!! $p["official_url"] ? '
    <a href="' . $siteContextService->h($p["official_url"]) . '" target="_blank" 
        rel="noopener">الموقع الرسمي للفندق
    </a>' : '' !!}{!! $p["sample_listing"] ? '
    <p class="note">هذا عرض تجريبي، وصوره الحالية توضيحية. لا يمثل حجزًا لدى ' . 'فندق فعلي.
    </p>' : '' !!}
</div>
</div>
<form class="box hotel-filter hotel-stay-search hotel-query-panel" method="get" action="/offer">
    <h2>ابحث عن التواريخ المناسبة
    </h2>
    <input type="hidden" name="id" 
        value="{!! (int) $o["id"] !!}">{!! $hotelsService->hotelSearchControls($input) !!}
</form>
@if($error)
    <div class="error">{{ $error }}
    </div>
@endif()
<div class="hotel-rooms-heading">
    <div>
        <span class="eyebrow dark">خيارات تناسب إقامتك
        </span>
        <h2>اختر نوع الغرفة
        </h2>
    </div>
    <small>{!! $stay ? $siteContextService->h($stay["nights"]) . ' ليلة · ' . 
        $siteContextService->h($stay["rooms"]) . ' غرفة' : '' !!}
    </small>
</div>
<div class="hotel-rooms">
