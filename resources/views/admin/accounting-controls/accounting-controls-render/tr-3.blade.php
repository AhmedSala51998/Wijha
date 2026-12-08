{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr>
    <td>{{ $r['code'] }}
    </td>
    <td>{{ $catalog->label($r) }}
    </td>
    <td>{!! $travelBookingService->money($r['debit']) !!}
    </td>
    <td>{!! $travelBookingService->money($r['credit']) !!}
    </td>
</tr>
