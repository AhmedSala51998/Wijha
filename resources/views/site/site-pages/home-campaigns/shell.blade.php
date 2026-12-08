{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/home-extras.css">{!! "\n" !!}
<section class="shell section home-campaign-banner">
    <div class="wijha-campaign-banner">
        <div class="campaign-art" aria-hidden="true">
            <div class="campaign-orbit">
            </div>
            <div class="campaign-ticket">
                <span>WIJHA · وجهة
                </span>
                <strong>{!! $campaignEn ? 'YOUR NEXT
                    <br>DESTINATION' : 'وجهتك
                    <br>القادمة' !!}
                </strong>
                <div class="ticket-route">
                    <span>✈
                    </span>
                    <i>
                    </i>
                    <span>↗
                    </span>
                </div>
                <small>{!! $campaignEn ? 'EXPLORE · PLAN · TRAVEL' : 'استكشف · خطط · سافر' !!}
                </small>
            </div>
            <span class="campaign-star">✦
            </span>
        </div>
        <div class="campaign-copy">
            <span class="campaign-tag">{!! $campaignEn ? 'START WITH A PLAN' : 'ابدأ بخطة' !!}
            </span>
            <h2>{!! $campaignEn ? 'A new destination. A trip made for you.' : 'وجهة جديدة، ورحلة على 
                مزاجك.' !!}
            </h2>
            <p>{!! $campaignEn ? 'Explore routes, compare travel dates and review the fare details before ' 
                . 'choosing your next trip.' : 'استكشف الرحلات، قارن أيام السفر، وراجع تفاصيل التذكرة قبل 
                اختيار رحلتك القادمة.' !!}
            </p>
            <a class="we-button" 
                href="{{ $siteContextService->url('/search', [ 'kind' => 'flight']) }}">{!! 
                $campaignEn ? 'Explore flights' : 'استكشف الرحلات' !!} ↗
            </a>
        </div>
    </div>
</section>{!! "\n" !!}
<section class="shell section wijha-campaigns">
    <div class="section-head">
        <div>
            <div class="eyebrow dark">{!! $campaignEn ? 'MORE WAYS TO TRAVEL' : 'اختيارات لرحلتك' !!}
            </div>
            <h2>{!! $campaignEn ? 'Find the next step in your journey' : 'اختار اللي يناسب خطتك' !!}
            </h2>
        </div>
        <a 
            href="{{ $siteContextService->url('/search', [ 'kind' => 'flight']) }}">{!! 
            $campaignEn ? 'View flights' : 'عرض الرحلات' !!} ←
        </a>
    </div>
    <div class="campaign-card-grid">
