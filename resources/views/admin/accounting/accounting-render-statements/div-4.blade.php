{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@if($row['account_type'] === 'equity')
    <div>
        <span>{{ $row['code'] . ' · ' . $catalog->label($row) }}
        </span>
        <strong>{!! $travelBookingService->money($row['amount']) !!}
        </strong>
    </div>
@endif()
