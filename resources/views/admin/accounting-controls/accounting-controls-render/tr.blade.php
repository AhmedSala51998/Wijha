{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr>
    <td>{{ $c['code'] }}
    </td>
    <td>{{ $catalog->label($c) }}
    </td>
    <td>{!! (int) $c['active'] ? 'نشط' : 'موقوف' !!}
    </td>
</tr>
