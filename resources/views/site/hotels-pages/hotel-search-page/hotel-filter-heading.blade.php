{{-- @preserve-markup --}}
<div class="hotel-filter-heading">
    <div>
        <span class="eyebrow dark">{{ $bookingLifecycleService->text('travel.refine_your_search') }}
        </span>
        <h2>{{ $bookingLifecycleService->text('travel.filters') }}
        </h2>
    </div>
    <a class="reset-action" 
        href="/search?kind=hotel">{{ $bookingLifecycleService->text('travel.reset') }}
    </a>
</div>
<p 
    class="hotel-filter-count">{!! count($cards) !!} {{ 
    $bookingLifecycleService->text('travel.stays_match_your_search') }}
</p>
<details class="hotel-filter-group" open>
    <summary>{{ $bookingLifecycleService->text('travel.property_rating') }}
    </summary>
    <div class="hotel-extra-filters">
        <label>{{ $bookingLifecycleService->text('travel.star_rating') }}
            <select name="stars">
                <option value="0">{{ $bookingLifecycleService->text('travel.all_ratings') }}
                </option>
