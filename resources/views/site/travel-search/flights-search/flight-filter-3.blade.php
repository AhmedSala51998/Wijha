{{-- @preserve-markup --}}
</details>{!! "\n  " !!}
<details class="flight-filter" open>
    <summary>السعر للمسافر
    </summary>
    <div class="flight-price-range">
        <span>{!! $travelBookingService->money($minPrice) !!}
        </span>
        <output id="flight-price-output">{!! $travelBookingService->money($maxPrice) !!}
        </output>
    </div>
    <input class="flight-range" type="range" id="flight-price-range" min="{!! $minPrice !!}" 
        max="{!! $maxPrice !!}" value="{!! $maxPrice !!}" step="1" aria-label="أقصى سعر للمسافر">
</details>{!! "\n  " !!}
<label class="clock-switch">
    <input type="checkbox" id="flight-clock24"> عرض الأوقات بتنسيق 24 ساعة
</label>{!! "\n " !!}
</aside>{!! "\n " !!}
<div class="flight-results-column">
    <div class="connection-filter-tabs" role="group" aria-label="نوع مسار الرحلة">
        <button type="button" data-connection-filter="all">كل الرحلات
        </button>
        <button type="button" data-connection-filter="0">مباشرة
        </button>
        <button type="button" data-connection-filter="1only">توقف واحد
        </button>
        <button type="button" data-connection-filter="2only">توقفان
        </button>
    </div>{!! "\n  " !!}
