{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr>
    <td>{{ $c['currency_code'] }}
    </td>
    <td>{{ $catalog->label($c) }}
    </td>
</tr>
