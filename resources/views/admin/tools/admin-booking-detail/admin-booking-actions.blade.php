{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
</section>
<div class="admin-booking-actions">
    @if($adminCan("booking")){!! $adminStatusForm($b) !!}
    @endif()
    <a class="btn" target="_blank" 
        href="{{ $siteContextService->url('/admin/bookings', ['detail' => $id, 'print' => 1]) }}">{!! $adminIcon('reports') !!} 
        طباعة / حفظ PDF
    </a>
</div>
</section>
