{{-- @preserve-markup --}}
</div>{!! "\n  " !!}
<script type="application/json" 
    id="flight-result-index">{!! json_encode($flightIndexData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS 
    | JSON_HEX_QUOT) !!}
</script>{!! "\n  " !!}
<div class="flight-pagination">
    <button type="button" 
        class="btn secondary" data-flight-prev>{!! $bookingLifecycleService->text('travel.previous') !!}
    </button>
    <span data-flight-page role="status">
    </span>
    <button type="button" 
        class="btn secondary" data-flight-next>{!! $bookingLifecycleService->text('travel.next') !!}
    </button>
</div>{!! "\n" !!}{!! "\n  " !!}
<link rel="stylesheet" href="/assets/home-extras.css?v=20261203-empty-flight-card">{!! "\n  " !!}
<div class="flight-empty wijha-no-flights" {!! $offers ? 'hidden' : '' !!} role="status">{!! "\n   " !!}
    <svg class="empty-flight-art" viewBox="0 0 160 140" fill="none" aria-hidden="true">
        <circle cx="80" cy="65" r="54" fill="currentColor" opacity=".08"/>
        <path d="M27 56l44 5 47-26c9-5 24-4 25 1 1 5-5 10-12 14L80 81 40 95l-12-9 35-22-36-8z" 
            stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
        <path d="M69 55L44 34l14-4 39 19" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
        <circle cx="83" cy="100" r="25" fill="var(--we-bg)" stroke="currentColor" stroke-width="3"/>
        <circle cx="81" cy="98" r="11" stroke="currentColor" stroke-width="3"/>
        <path d="M89 106l11 11" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        <path d="M24 116h22M119 72h13" stroke="#eea33b" stroke-width="4" stroke-linecap="round"/>
    </svg>{!! "\n   " !!}
    <h2>{!! $bookingLifecycleService->text('travel.no_flights_match_your_search') !!}
    </h2>
    <p>{!! 
        $bookingLifecycleService->
        text('travel.try_another_date_destination_or_filter_to_explore_more_options') !!}
    </p>{!! "\n   " !!}
    <div class="empty-flight-actions">
        <button type="button" 
            class="we-button" data-edit-flight-search>{!! 
            $bookingLifecycleService->text('travel.edit_search') !!}
        </button>
        <button type="button" 
            class="we-button we-secondary reset-action" data-empty-reset>{!! 
            $bookingLifecycleService->text('travel.reset_filters') !!}
        </button>
    </div>{!! "\n  " !!}
</div>{!! "\n  " !!}
<script src="/assets/home-extras.js" defer>
</script>{!! "\n " !!}
</div>{!! "\n " !!}
</div>{!! "\n" !!}
</section>{!! "\n" !!}
<script src="/assets/flight-search-controls.js?v=5" defer>
</script>
<script src="/assets/journey.js" defer>
</script>
<script src="/assets/flights.js?v=6" defer>
</script>{!! "\n" !!}
<script>
    (() => {
        const page = document.querySelector('.flight-search-page');
        const bar = page?.querySelector('.flight-search-bar');
        if (!page || !bar) return;

        const updateStickyState = () => {
            page.classList.toggle('search-controls-stuck', bar.getBoundingClientRect().top <= 0);
        };

        window.addEventListener('scroll', updateStickyState, { passive: true });
        window.addEventListener('resize', updateStickyState, { passive: true });
        updateStickyState();
    })();
</script>
