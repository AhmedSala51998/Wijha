{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<div class="row">
    <span>{{ $r["name"] }} · {!! $travelBookingService->money($r["price"]) !!} / {{ $english ? 'night' : 'ليلة' }} · {{ $english ? 'Inventory' : 'مخزون' }} {{ 
        $r["inventory"] }}
    </span>
    <a href="{{ $siteContextService->url('/admin/hotels', ['hotel' => $id, 'room' => (int) $r['id']]) }}">{{ $english ? 'Edit' : 'تعديل' }}
    </a>
</div>
