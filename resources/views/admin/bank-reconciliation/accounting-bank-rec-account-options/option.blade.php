{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{!! (int) $a['id'] !!}">{{ $a['code'] . ' · ' . $catalog->label($a) }}
</option>
