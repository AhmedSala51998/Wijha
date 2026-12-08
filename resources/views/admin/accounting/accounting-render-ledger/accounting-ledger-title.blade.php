{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<div class="accounting-ledger-title">
    <strong>{{ $account['code'] . ' · ' . $catalog->label($account) }}
    </strong>
    <span>الرصيد الافتتاحي: {!! $travelBookingService->money($opening) !!}
    </span>
</div>
<div class="accounting-table">
    <table>
        <thead>
            <tr>
                <th>التاريخ
                </th>
                <th>القيد
                </th>
                <th>البيان
                </th>
                <th>مدين
                </th>
                <th>دائن
                </th>
                <th>الرصيد الجاري
                </th>
            </tr>
        </thead>
        <tbody>
            <tr class="accounting-opening">
                <td>{{ $from }}
                </td>
                <td>—
                </td>
                <td>رصيد افتتاحي
                </td>
                <td>—
                </td>
                <td>—
                </td>
                <td>{!! $travelBookingService->money($running) !!}
                </td>
            </tr>
