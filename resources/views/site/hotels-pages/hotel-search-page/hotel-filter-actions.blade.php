{{-- @preserve-markup --}}
</div>
</details>
<div class="hotel-filter-actions">
    <button class="btn" type="submit">{{ $bookingLifecycleService->text('travel.apply_filters') }}
    </button>
</div>
</form>
</aside>
<div class="hotel-results-content">
    <div class="hotel-results-heading">
        <div>
            <h2>{{ $bookingLifecycleService->text('travel.available_stays') }}
            </h2>
            <p>{!! count($cards) !!} {{ $bookingLifecycleService->text('travel.stays_currently_available') 
                }}
            </p>
        </div>
        <span 
            class="hotel-results-total">{!! count($cards) !!} {{ 
            $bookingLifecycleService->text('travel.results') }}
        </span>
    </div>
