{{-- @preserve-markup --}}
<a class="admin-chart-column" href="{{ $href }}" title="{{ $title }}" aria-label="{{ $title }}" 
    style="--chart-height:{!! $height !!}%">
    <strong>{{ $period['bookings'] }}
    </strong>
    <span class="admin-chart-track">
        <i>
        </i>
    </span>
    <small>{{ $period['label'] }}
    </small>
</a>
