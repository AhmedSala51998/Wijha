{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
@inject('siteContextService', 'App\Services\SiteContextService')
<div class="row">
    <div>
        <strong>{{ $catalog->offer($o, 'title') }}
        </strong>
        <p>{!! $travelBookingService->money($o['price']) !!} · {{ $o['active'] ? 'منشور' : 'مخفي' }}
            @if($o['kind'] === 'flight') · سعة {{ $o['seat_capacity'] ?? '—' }} مقعد
            @endif()
        </p>
    </div>
    <div>
        <a class="text-link" href="{{ $siteContextService->url('/admin/offers', ['edit' => $o['id']]) }}">تعديل
        </a>
        @if($o['kind'] === 'flight')
            <br>
            <a class="text-link" href="{{ $siteContextService->url('/admin/offers', ['reverse' => $o['id']]) }}">إضافة رحلة عودة
            </a>
        @endif()
    </div>
</div>
