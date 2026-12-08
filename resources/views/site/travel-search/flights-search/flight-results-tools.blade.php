{{-- @preserve-markup --}}
<div class="flight-results-tools">
    <div class="flight-sort-tabs" role="group" aria-label="ترتيب الرحلات">
        <button type="button" class="is-active" data-sort="price">
            <strong>الأقل سعرًا
            </strong>
            <small>{!! $travelBookingService->money($minPrice) !!}
            </small>
        </button>
        <button type="button" data-sort="value">
            <strong>أفضل قيمة
            </strong>
            <small>السعر ومدة الرحلة
            </small>
        </button>
        <button type="button" data-sort="duration">
            <strong>الأقصر
            </strong>
            <small>أقصر مدة سفر
            </small>
        </button>
    </div>
    <button class="calendar-toggle" type="button" aria-expanded="true" aria-controls="flight-calendar-wrap">
        <svg class="calendar-toggle-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="3.5" y="5.5" width="17" height="15" rx="3"/>
            <path d="M8 3.5v4M16 3.5v4M3.5 10h17M8 13.5h2M13 13.5h3M8 17h2"/>
        </svg>
        <span>إخفاء تقويم الأسعار
        </span>
        <svg class="calendar-toggle-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="m5 7.5 5 5 5-5"/>
        </svg>
    </button>
</div>{!! "\n  " !!}
<div id="flight-calendar-wrap">
