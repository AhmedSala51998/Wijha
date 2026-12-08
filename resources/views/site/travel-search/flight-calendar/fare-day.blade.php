{{-- @preserve-markup --}}
 
@if($day['price'] === null)
<span class="fare-day unavailable" aria-disabled="true">
@else
<a class="fare-day{!! $isCurrent ? ' selected' : '' !!}{!! $isLow ? ' cheapest' : '' !!}" 
    href="{{ $link($day['date'], $start->format('Y-m-d')) }}" {!! $isCurrent ? 'aria-current="date"' : '' !!}>
@endif
    <span>{{ $langEn ? $dt->format('D') : ['Sun' => 'الأحد', 'Mon' => 'الإثنين', 'Tue' => 'الثلاثاء', 'Wed' 
        => 'الأربعاء', 'Thu' => 'الخميس', 'Fri' => 'الجمعة', 'Sat' => 'السبت'][$dt->format('D')] }}
    </span>
    <strong>{{ $dt->format('d/m') }}
    </strong>
    <small>{!! $day['price'] === null ? '—' : $siteContextService->h((string) $day['price']) . ' ' . 
        ($langEn ? 'SAR' : 'ر.س') !!}
    </small>
    @if($isLow)
        <em>{!! $langEn ? 'Lowest' : 'الأرخص' !!}
        </em>
    @endif()
@if($day['price'] === null)
</span>{!! "\n " !!}
@else
</a>{!! "\n " !!}
@endif
