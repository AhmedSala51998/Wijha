{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{!! (int) $o["id"] !!}">{{ $catalog->offer($o, 'title') }}
</option>
