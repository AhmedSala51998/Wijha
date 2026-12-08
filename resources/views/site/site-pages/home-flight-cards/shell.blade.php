{{-- @preserve-markup --}}
<section class="shell section home-flight-section">{!! "\n " !!}
    <div class="section-head">
        <div>
            <div class="eyebrow dark">{!! $en ? 'YOUR NEXT JOURNEY' : 'رحلتك القادمة' !!}
            </div>
            <h2>{!! $en ? 'Discover a route that suits you' : 'وجهات تستحق رحلتك' !!}
            </h2>
            <p 
                class="muted">{!! $en ? 'Compare the date, baggage and fare before booking.' : 'اختر وجهتك، 
                ثم قارن التاريخ والأمتعة وفئة التذكرة قبل الحجز.' !!}
            </p>
        </div>
        <a 
            href="{{ $siteContextService->url('/search', [ 'kind' => 'flight']) }}">{!! $en ? 
            'All flights' : 'كل الرحلات' !!} ←
        </a>
    </div>{!! "\n " !!}
    <div class="home-route-tabs" role="group" aria-label="تصفية الرحلات المقترحة">
        <button type="button" class="is-active" data-home-routes="all">كل الوجهات
        </button>
        <button type="button" data-home-routes="direct">رحلات مباشرة
        </button>
        <button type="button" data-home-routes="saved">المفضلة 
            <span data-saved-count>0
            </span>
        </button>
    </div>{!! "\n " !!}
    <div class="home-flight-grid">{!! "\n " !!}
