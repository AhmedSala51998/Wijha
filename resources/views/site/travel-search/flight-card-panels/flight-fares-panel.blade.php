{{-- @preserve-markup --}}
   
<section class="flight-fares-panel" id="fares-{!! $o['id'] !!}" hidden>
    <div class="fare-panel-title">
        <div>
            <h3>اختر نوع التذكرة
            </h3>
            <p>اختر الخيار الذي يناسبك!
            </p>
        </div>
        <div class="fare-panel-arrows">
            <button type="button" data-fares-shift="prev" aria-label="الفئات السابقة">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m14.5 5-7 7 7 7"/>
                </svg>
            </button>
            <button type="button" data-fares-shift="next" aria-label="الفئات التالية">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m9.5 5 7 7-7 7"/>
                </svg>
            </button>
        </div>
    </div>
    <div class="flight-fare-rail">{!! "\n   " !!}
