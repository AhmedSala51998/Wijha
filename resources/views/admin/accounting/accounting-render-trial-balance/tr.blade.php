{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr>
    <td>{{ $row['code'] }}
    </td>
    <td>{{ $catalog->label($row) }}
    </td>
    <td>{{ $accountingTypeLabel($row['account_type']) }}
    </td>
