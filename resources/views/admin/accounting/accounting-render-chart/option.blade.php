{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option 
    value="{!! (int) $option['id'] !!}"{!! (int) $option['id'] === $parentId ? ' selected' : '' !!}>{{ 
    $option['code'] . ' · ' . $catalog->label($option) }}
</option>
