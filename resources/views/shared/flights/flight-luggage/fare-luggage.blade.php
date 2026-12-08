{{-- @preserve-markup --}}
<svg class="fare-luggage" viewBox="0 0 48 64" aria-hidden="true">
    <defs>
        <linearGradient id="{!! $id !!}" x1="0" y1="0" x2="1" y2="0">
            <stop stop-color="#6ca6c2"/>
            <stop offset=".45" stop-color="#99c5da"/>
            <stop offset="1" stop-color="#3d7390"/>
        </linearGradient>
    </defs>
    <ellipse cx="25" cy="58" rx="18" ry="3" fill="#17354a" opacity=".12"/>
    <path d="M19 17V5q0-3 3-3h6q3 0 3 3v12" fill="none" stroke="#7a898d" stroke-width="2.6"/>
    <path d="M20 6h10" stroke="#b7c2c6" stroke-width="2"/>
    <rect x="{!! $left + 2 !!}" y="54" width="5" height="7" rx="2.5" fill="#365366"/>
    <rect x="{!! $left + $width - 7 !!}" y="54" width="5" height="7" rx="2.5" fill="#365366"/>
    <path d="M{!! $left + $width - 2 !!} 16l5 3v34l-5 4Z" fill="#356c87" stroke="#37627b"/>
    <rect x="{!! $left !!}" y="16" width="{!! $width !!}" height="39" rx="5" fill="url(#{!! $id !!})" 
        stroke="#4a7f9b" stroke-width="1.5"/>
    <path d="M{!! $left + 6 !!} 23v24m7-24v24m7-24v24" stroke="#b8d7e5" stroke-width="1.6" opacity=".65"/>
    <path d="M{!! $left + 2 !!} 20q3-3 7-2" stroke="#e1f1f8" stroke-width="1.5" fill="none"/>
    <rect x="{!! $left + $width - 3 !!}" y="29" width="2.5" height="10" rx="1" fill="#17354a"/>
</svg>
