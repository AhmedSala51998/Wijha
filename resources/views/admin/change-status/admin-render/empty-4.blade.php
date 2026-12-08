{{-- @preserve-markup --}}
@if(!$rows)
    <div class="empty">لا توجد تعديلات مطابقة للبحث.
    </div>
@endif()
</div>
</section>{!! $adminToolsService->adminPager("audit") !!}
