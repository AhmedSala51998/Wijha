{{-- @preserve-markup --}}
<div class="box">
    <span class="admin-kpi-icon">{!! $adminToolsService->adminIcon($icon) !!}
    </span>
    <span class="admin-kpi-copy">
        <span>{{ $label }}
        </span>
        <strong>{!! $key === "paid" ? $travelBookingService->money($stats[$key]) : 
            $siteContextService->h($stats[$key]) !!}
        </strong>
        <small>{{ $hint }}
        </small>
    </span>
</div>
