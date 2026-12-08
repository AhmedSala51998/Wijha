{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{!! (int) $c['id'] !!}">{{ $c['code'] . ' · ' . $catalog->label($c) }}
</option>
