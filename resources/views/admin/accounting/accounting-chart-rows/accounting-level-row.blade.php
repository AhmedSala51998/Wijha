{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr class="accounting-level-row accounting-level-{!! $level !!}">
    <td>
        <span class="accounting-level-badge">المستوى {!! $level !!}
        </span>
    </td>
    <td>
        <strong>{{ $row['code'] }}
        </strong>
    </td>
    <td>
        <span class="accounting-tree-name" 
            style="--tree-level:{!! max(0, $level - 1) !!}">{!! $group ? 
            $adminToolsService->adminIcon('chevron') : '' !!}{{ $catalog->label($row) }}
        </span>
    </td>
    <td>{{ $accountingTypeLabel($row['account_type']) }}
    </td>
    <td>{!! $travelBookingService->money($totals[$id] ?? $row['direct_balance']) !!}
    </td>
    <td>{!! $group ? 'تجميعي' : ((int) $row['active'] ? 'تفصيلي' : 'موقوف') !!}
    </td>
</tr>
