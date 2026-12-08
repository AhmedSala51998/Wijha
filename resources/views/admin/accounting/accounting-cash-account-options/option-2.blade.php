{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{!! (int) $account['id'] !!}" data-account-payment-method="{{ $account['suggested_payment_method'] ?? '' }}">{{ $account['code'] . ' · ' . $catalog->label($account) }}
</option>
