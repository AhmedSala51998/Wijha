{{-- @preserve-markup --}}
<a class="box admin-kpi-link" href="{{ $href }}" title="فتح الحجوزات المرتبطة: {{ $label }}">
    <span class="admin-kpi-icon">{!! $adminToolsService->adminIcon($icon) !!}
    </span>
    <span class="admin-kpi-copy">
        <span>{{ $label }}
        </span>
        <strong>{!! $value !!}
        </strong>
        <small>{{ $hint }} · عرض التفاصيل
        </small>
    </span>
</a>
