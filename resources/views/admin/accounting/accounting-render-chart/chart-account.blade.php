{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr id="chart-account-{!! $id !!}">
    <td>
        <strong>{{ $row['code'] }}
        </strong>
    </td>
    <td>
        <strong>{{ $catalog->label($row) }}
        </strong>
    </td>
    <td>{!! $parent ? '
        <a class="accounting-chart-parent-link" 
            href="' . $parentHref . '">' . $siteContextService->h($parent['code'] . ' · ' . 
            $parent['name_ar']) . '
        </a>' : '—' !!}
    </td>
    <td>
        <span class="accounting-level-badge">المستوى {!! (int) $row['level'] !!}
        </span>
    </td>
    <td>{{ $accountingTypeLabel($row['account_type']) }}
    </td>
    <td>{!! $travelBookingService->money($totals[$id] ?? $row['direct_balance']) !!}
    </td>
    <td>{!! (bool) $row['is_group'] ? 'تجميعي' : ((int) $row['active'] ? 'تفصيلي' : 'موقوف') !!}
    </td>
    <td>@if($level < 4)
            @include('admin.accounting.accounting-render-chart.accounting-chart-open')
        @else()
            @include('admin.accounting.accounting-render-chart.muted')
        @endif()
        @include('admin.accounting.accounting-render-chart.accounting-chart-edit')
    </td>
</tr>
