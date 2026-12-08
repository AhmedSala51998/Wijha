{{-- @preserve-markup --}}
<tr>
    <td>{{ $r['revaluation_date'] }}
    </td>
    <td>{{ $r['currency_code'] }}
    </td>
    <td>{{ $r['closing_rate'] }}
    </td>
    <td>#{!! (int) $r['entry_id'] !!}
    </td>
    <td>{{ $r['description'] }}
    </td>
</tr>
