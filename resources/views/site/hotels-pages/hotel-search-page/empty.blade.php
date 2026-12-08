{{-- @preserve-markup --}}
@if(!$cards && !$error)
    <div class="hotel-empty-state" role="status" aria-live="polite">
        <div class="hotel-empty-state-icon" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 28.5 32 12l20 16.5V52a3 3 0 0 1-3 3H15a3 3 0 0 1-3-3V28.5Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                <path d="M25 55V37h14v18M8 29l24-20 24 20M45 18v-6h7v12" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="48" cy="47" r="9" fill="var(--public-surface)" stroke="currentColor" stroke-width="3"/>
                <path d="m54.5 53.5 5 5" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </div>
        <span class="hotel-empty-kicker">{{ $bookingLifecycleService->serviceText('نتائج البحث', 'Search results') }}</span>
        <h2>{{ $bookingLifecycleService->serviceText('لم نعثر على إقامة مناسبة', 'No stays found') }}</h2>
        <p>{{ $bookingLifecycleService->text('travel.no_stays_are_available_for_these_dates_and_guests_try_another_destina' . 'tion_or_adjust_y') }}</p>
        <div class="hotel-empty-hints" aria-label="{{ $bookingLifecycleService->serviceText('اقتراحات', 'Suggestions') }}">
            <span>{{ $bookingLifecycleService->serviceText('جرّب مدينة أخرى', 'Try another city') }}</span>
            <span>{{ $bookingLifecycleService->serviceText('غيّر تواريخ الإقامة', 'Change your stay dates') }}</span>
            <span>{{ $bookingLifecycleService->serviceText('قلّل عدد الضيوف', 'Reduce the number of guests') }}</span>
        </div>
        <a class="hotel-empty-action" href="#hotel-search-form">
            {{ $bookingLifecycleService->serviceText('تعديل البحث', 'Edit search') }}
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12M10 4l6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </div>
@endif
{!! $travelBookingService->pagination("search", $current, $pages, array_merge($input, ["page" 
    => "search", "kind" => "hotel"])) !!}
</div>
</div>
</section>
