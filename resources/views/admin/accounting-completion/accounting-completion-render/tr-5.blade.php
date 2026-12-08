{{-- @preserve-markup --}}
<tr>
    <td>{{ $a['asset_name'] }}
    </td>
    <td>{{ $a['acquisition_date'] }}
    </td>
    <td>{!! $travelBookingService->money($a['cost']) !!}
    </td>
    <td>{!! (int) $a['useful_life_months'] !!}
    </td>
    <td>{!! (int) $a['depreciation_count'] !!}
    </td>
    <td>{{ !empty($a['last_depreciation_month']) ? substr((string) $a['last_depreciation_month'], 0, 7) : '—' }}
    </td>
    <td>{{ $catalogTranslations->display((string) $a['accumulated_account_name'], $a['accumulated_account_name_en']) }}
    </td>
    <td>{{ $catalogTranslations->display((string) $a['depreciation_account_name'], $a['depreciation_account_name_en']) }}
    </td>
    <td>{!! $travelBookingService->money($a['depreciated']) !!}
    </td>
    <td>{!! $travelBookingService->money(max(0, (float) ($a['current_basis'] ?? $a['cost']) - (float) $a['depreciated'])) !!}
    </td>
</tr>
