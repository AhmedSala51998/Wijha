{{-- @preserve-markup --}}
</div>
</details>{!! "\n  " !!}
<details class="flight-filter" open>
    <summary>الوقت
    </summary>
    <h3>المغادرة {!! $from !== '' ? 'من ' . $siteContextService->h($from) : '' !!}
    </h3>
    <div class="time-filter-grid" data-time-filter="departure">
