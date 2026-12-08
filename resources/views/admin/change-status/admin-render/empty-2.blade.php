{{-- @preserve-markup --}}
@if(!$rows)
    <div class="empty admin-user-empty">لا يوجد عملاء مطابقون للبحث.
    </div>
@endif()
</section>{!! $adminToolsService->adminPager("users") !!}
