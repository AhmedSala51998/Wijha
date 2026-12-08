{{-- @preserve-markup --}}
<section class="fare-calendar" 
    aria-label="{!! $langEn ? 'Flight fare calendar' : 'تقويم أسعار الرحلات' !!}">{!! "\n " !!}
    <div class="fare-calendar-head">
        <div>
            <span class="eyebrow dark">{!! $langEn ? 'PLAN YOUR FLIGHT' : 'خطط لرحلتك' !!}
            </span>
            <h2>{!! $langEn ? 'Explore fares by day' : 'استكشف الأسعار حسب اليوم' !!}
            </h2>
            <p>{!! $langEn ? 'Illustrative prices per traveler. Choose a day to update the flight results.' 
                : 'أسعار تجريبية للمسافر. اختر يومًا لتحديث نتائج الرحلات.' !!}
            </p>
        </div>
        <div class="fare-legend">
            <i>
            </i>{!! $langEn ? 'Lowest fare in this period' : 'أقل سعر خلال الفترة' !!}
        </div>
    </div>{!! "\n " !!}
    <div class="fare-calendar-nav">
        <button class="fare-nav" type="button" data-fare-shift="previous" 
            aria-label="{!! $langEn ? 'Previous days' : 'الأيام السابقة' !!}">‹
        </button>
        <div class="fare-days">{!! "\n " !!}
