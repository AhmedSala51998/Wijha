{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@if($row['account_type'] === 'liability')
    <div>
        <span>{{ $row['code'] . ' · ' . $catalog->label($row) }}
        </span>
        <strong>{!! $travelBookingService->money($row['amount']) !!}
        </strong>
    </div>
@endif()
