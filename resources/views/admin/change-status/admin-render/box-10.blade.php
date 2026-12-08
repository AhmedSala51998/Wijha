{{-- @preserve-markup --}}
<section class="box admin-audit-workspace">
    <div class="admin-audit-heading">
        <div>
            <span class="eyebrow dark">الرقابة والمتابعة
            </span>
            <h2>سجل التعديلات
            </h2>
            <p>راجع الإجراءات الإدارية ووقتها والجهة التي أجرتها.
            </p>
        </div>
        <span class="admin-audit-icon">{!! $adminToolsService->adminIcon("audit") !!}
        </span>
    </div>{!! $adminToolsService->adminFilters("audit") !!}
    <div class="admin-audit-list">
