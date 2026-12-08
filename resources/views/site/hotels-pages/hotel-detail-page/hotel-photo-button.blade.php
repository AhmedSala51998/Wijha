{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<button type="button" class="hotel-photo-button" data-hotel-photo="{{ $photo }}">
    <img src="{{ $photo }}" loading="lazy" alt="{{ $catalog->offer($o, 'title') }}">
</button>
