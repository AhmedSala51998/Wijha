{{-- @preserve-markup --}}
</div>
<button type="button" class="fare-select" data-travelers-done>تم
</button>
</div>
</div>{!! "\n  " !!}
<button class="flight-search-submit" type="submit">
    <svg class="flight-search-submit-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="10.8" cy="10.8" r="6.6"/>
        <path d="m16 16 4.2 4.2"/>
    </svg>
    <span>{!! $bookingLifecycleService->text('travel.search_flights') !!}
    </span>
</button>{!! "\n " !!}
</div>{!! "\n " !!}
<div data-multi-legs {!! $trip === 'multi' ? '' : 'hidden' !!}>
