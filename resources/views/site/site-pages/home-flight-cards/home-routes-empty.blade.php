{{-- @preserve-markup --}}
 
</div>
<p class="home-routes-empty" hidden 
    role="status">لا توجد رحلات في هذا الاختيار. احفظ رحلة بعلامة القلب لتجدها هنا.
</p>{!! "\n" !!}
</section>{!! "\n" !!}
<section class="shell section journey-tools">
    <div class="journey-recent">
        <div class="section-head">
            <div>
                <div class="eyebrow dark">كمّل خطتك
                </div>
                <h2>عمليات البحث الأخيرة
                </h2>
            </div>
            <button type="button" class="text-link" data-clear-recent>مسح السجل
            </button>
        </div>
        <div data-recent-searches>
            <p class="muted">عمليات البحث التي تجريها على هذا الجهاز ستظهر هنا.
            </p>
        </div>
    </div>
    <aside class="journey-guide">
        <span class="eyebrow">قبل الإقلاع
        </span>
        <h2>رحلة مرتبة من أول خطوة
        </h2>
        <p>راجع الأمتعة وشروط التذكرة، وجهّز بيانات المسافرين، وتابع طلبك من حسابك.
        </p>
        <a href="{{ $siteContextService->url('/guide') }}">دليل السفر والحجز ←
        </a>
        <a href="{{ $siteContextService->url('/my') }}">متابعة طلباتي ←
        </a>
    </aside>
</section>{!! "\n" !!}
<script src="/assets/journey.js" defer>
</script>{!! "\n" !!}
