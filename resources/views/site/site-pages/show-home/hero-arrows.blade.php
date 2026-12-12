{{-- @preserve-markup --}}
</div>
<div class="hero-arrows">
    <button type="button" class="hero-arrow hero-pause" aria-label="إيقاف العرض التلقائي" 
        aria-pressed="false">
        <svg class="hero-control-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path class="pause-shape" d="M7 5h4v14H7zM13 5h4v14h-4z"/>
            <path class="play-shape" d="M6.5 5v14L17.5 12 6.5 5z"/>
        </svg>
    </button>
    <span class="hero-counter" dir="ltr" aria-live="off">1 / {!! count($slides) !!}
    </span>
    <button type="button" class="hero-arrow" data-direction="prev" 
        aria-label="{!! $heroEn ? 'Previous slide' : 'الشريحة السابقة' !!}">‹
    </button>
    <button type="button" class="hero-arrow" data-direction="next" 
        aria-label="{!! $heroEn ? 'Next slide' : 'الشريحة التالية' !!}">›
    </button>
</div>
</div>
</section>
<script src="/assets/carousel.js" defer>
</script>
<div class="shell search-wrap">
    <form class="search-panel" method="get" action="/search">
        <div class="toggle" role="radiogroup" aria-label="نوع الحجز">
            <label>
                <input type="radio" name="kind" value="flight" checked> ✈ الطيران
            </label>
            <label>
                <input type="radio" name="kind" value="hotel"> 
                <svg class="hotel-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" 
                    stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path 
                        d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16M2 21h20M9 7h1m4 0h1M9 11h1m4 0h1M9 
                        15h1m4 0h1M10 21v-3h4v3"/>
                </svg> الفنادق
            </label>
        </div>
        <link rel="stylesheet" href="/assets/flights.css?v=9">
        <fieldset class="search-fields" data-search="flight">
