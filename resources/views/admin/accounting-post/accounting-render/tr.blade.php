{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<tr>
    <td>{{ $line['entry_date'] }}
    </td>
    <td>#{!! (int) $line['id'] !!}
    </td>
    <td>{{ $adminAccountingService->accountingSourceLabel($line['source_type']) }}
    </td>
    <td>{{ $isEnglish ? (($line['description_en'] ?? '') ?: $line['description']) : $line['description'] }}{!! ($isEnglish ? ($line['line_description_en'] ?? '') : $line['line_description']) && trim((string) ($isEnglish ? ($line['line_description_en'] ?? '') : $line['line_description'])) !== trim((string) ($isEnglish ? (($line['description_en'] ?? '') ?: $line['description']) : $line['description'])) ? '
        <small>' . $siteContextService->h($isEnglish ? ($line['line_description_en'] ?? '') : $line['line_description']) . '
        </small>' : '' !!}{!! $line['supplier'] ? ' · ' . $siteContextService->h($line['supplier']) : '' !!}
    </td>
    <td>{{ $line['code'] . ' ' . $catalog->label($line) }}
    </td>
    <td>{!! !empty($line['cost_center_code']) ? $siteContextService->h($line['cost_center_code'] . ' · ' . 
        $line['cost_center_name']) : '—' !!}
    </td>
    <td>{!! (float) $line['debit'] > 0 ? $travelBookingService->money($line['debit']) : '—' !!}
    </td>
    <td>{!! (float) $line['credit'] > 0 ? $travelBookingService->money($line['credit']) : '—' !!}
    </td>
</tr>
