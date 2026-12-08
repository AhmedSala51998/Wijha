{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option 
    value="{{ $c['currency_code'] }}"{!! $c['currency_code'] === 'SAR' ? ' selected' : '' !!}>{{ 
    $c['currency_code'] . ' · ' . $catalog->label($c) }}
</option>
