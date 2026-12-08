{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<div>
    <span>{{ $row['code'] . ' · ' . $catalog->label($row) }}
    </span>
    <strong>{!! $travelBookingService->money($row['amount']) !!}
    </strong>
</div>
