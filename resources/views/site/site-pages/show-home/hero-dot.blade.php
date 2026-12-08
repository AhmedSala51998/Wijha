{{-- @preserve-markup --}}
<button class="hero-dot{!! $i === 0 ? ' is-active' : '' !!}" type="button" 
    aria-label="{!! $heroEn ? 'Slide ' : 'الشريحة ' !!}{!! $i + 1 !!}" 
    aria-current="{!! $i === 0 ? 'true' : 'false' !!}" data-slide="{!! $i !!}">
</button>
