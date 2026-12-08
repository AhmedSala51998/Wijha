{{-- @preserve-markup --}}
<a class="admin-donut-slice {!! $class !!}" href="{!! $href !!}" aria-label="{{ $label . ': ' . $count }}" 
    title="{{ $label . ': ' . $count }}">
    <circle cx="60" cy="60" r="44" pathLength="100" stroke-dasharray="{!! $dash !!} {!! $gap !!}" 
        stroke-dashoffset="{!! $dashOffset !!}">
    <title>{{ $label . ': ' . $count }}
    </title>
</circle>
</a>
