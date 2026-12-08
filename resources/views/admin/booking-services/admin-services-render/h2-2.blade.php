{{-- @preserve-markup --}}
<h2>{{ request()->query('lang', app()->getLocale()) === 'en' ? 'Hotel reviews' : 'تقييمات الفنادق' }}
</h2>
