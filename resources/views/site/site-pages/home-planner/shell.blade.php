{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/home-planner.css">{!! "\n" !!}
<section class="shell section home-planner-section" aria-labelledby="planner-title">
    <div class="wijha-planner">{!! "\n " !!}
        <div class="planner-intro">
            <span class="eyebrow dark">{!! $plannerEn ? 'A TRIP THAT FITS YOU' : 'رحلة على مقاسك' !!}
            </span>
            <h2 
                id="planner-title">{!! $plannerEn ? 'Your next destination starts here' : 'وجهتك الجاية 
                تبدأ من هنا' !!}
            </h2>
            <p>{!! $plannerEn ? 'Choose your departure city and budget, then explore the available routes.' 
                : 'اختار مدينة المغادرة وحدد ميزانيتك، وشوف الرحلات المناسبة من العروض المتاحة.' !!}
            </p>
            <a class="planner-all" 
                href="{{ $siteContextService->url('/search', [ 'kind' => 'flight']) }}">{!! 
                $plannerEn ? 'Explore all flights' : 'استكشف كل الرحلات' !!} ↗
            </a>
        </div>{!! "\n " !!}
        <div class="planner-content">
            <form data-trip-planner class="planner-form">
                <label>{!! $plannerEn ? 'Departing from' : 'هتسافر منين؟' !!}
                    <select name="origin" data-lazy-cities="true" data-city-catalog="/assets/airports.json">
                        <option value="" selected>{!! $plannerEn ? 'All departure cities' : 'كل مدن المغادرة' !!}
                        </option>
