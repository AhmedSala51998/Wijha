{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{!! (int) $account['id'] !!}">{{ $account['code'] . ' · ' . $catalog->label($account) }}
</option>
