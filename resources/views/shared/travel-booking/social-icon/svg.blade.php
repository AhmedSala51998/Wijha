{{-- @preserve-markup --}}
<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" 
    stroke-linecap="round" stroke-linejoin="round">
    @if($name === 'instagram')
        @include('shared.travel-booking.social-icon.rect')
    @elseif($name === 'x')
        @include('shared.travel-booking.social-icon.path')
    @elseif($name === 'tiktok')
        @include('shared.travel-booking.social-icon.path-2')
    @endif()
</svg>
