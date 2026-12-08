{{-- @preserve-markup --}}
@if(!$rows)
    <div class="empty">لا توجد طلبات مطابقة.
    </div>
@endif()
</div>{!! $adminToolsService->adminPager("bookings") !!}
