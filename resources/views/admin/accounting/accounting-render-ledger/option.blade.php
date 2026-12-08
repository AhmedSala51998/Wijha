{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option 
    value="{!! (int) $account['id'] !!}" {!! $accountId === (int) $account['id'] ? 'selected' : '' !!}>{{ 
    $account['code'] . ' · ' . $catalog->label($account) }}
</option>
