{{-- @preserve-markup --}}
</div>{!! "\n " !!}
<div class="planner-empty" data-planner-empty {!! count($plannerRoutes) ? 'hidden' : '' !!}>
    <strong>{!! $plannerEn ? 'No routes match these choices' : 'مفيش رحلات مطابقة للاختيارات دي' !!}
    </strong>
    <p>{!! $plannerEn ? 'Try another city or increase the budget.' : 'جرّب مدينة تانية أو زوّد الميزانية.' 
        !!}
    </p>
    <button type="button" data-planner-reset>{!! $plannerEn ? 'Reset choices' : 'إعادة ضبط الاختيارات' !!}
    </button>
</div>{!! "\n " !!}
</div>{!! "\n" !!}
</div>
</section>{!! "\n" !!}
<section class="shell section travel-ready" aria-labelledby="travel-ready-title">
    <div class="ready-heading">
        <span class="eyebrow dark">{!! $plannerEn ? 'BEFORE YOU GO' : 'قبل ما تسافر' !!}
        </span>
        <h2 
            id="travel-ready-title">{!! $plannerEn ? 'A little planning. A smoother trip.' : 'خطوات بسيطة، 
            ورحلة أريح.' !!}
        </h2>
        <p>{!! $plannerEn ? 'Keep track of the essentials before your trip.' : 'رتّب الأساسيات خطوة بخطوة 
            قبل رحلتك.' !!}
        </p>
        <a 
            href="{{ $siteContextService->url('/guide') }}">{!! $plannerEn ? 'Read the 
            travel guide' : 'اقرأ دليل السفر' !!} ←
        </a>
        <div class="ready-progress">
            <span data-ready-count>0 / 4
            </span>
            <progress data-ready-progress value="0" max="4" 
                aria-label="{!! $plannerEn ? 'Travel preparation progress' : 'تقدم تجهيز السفر' !!}">
            </progress>
        </div>
        <small>{!! $plannerEn ? 'A planning checklist, not confirmation of travel requirements.' : 'قائمة 
            للتجهيز؛ راجع متطلبات وجهتك وشروط التذكرة.' !!}
        </small>
    </div>
    <div class="ready-checks">
