{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<div class="box meal-route">
    <h3>{{ $catalog->offer($o, 'title') }}
    </h3>
    <p>{{ $flightMealPolicy($fare) }}
    </p>
