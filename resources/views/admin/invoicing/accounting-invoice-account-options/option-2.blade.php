{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{!! (int) $a['id'] !!}" 
    data-account-type="{{ $a['account_type'] }}">{{ $a['code'] . ' · ' . $catalog->label($a) }}
</option>
