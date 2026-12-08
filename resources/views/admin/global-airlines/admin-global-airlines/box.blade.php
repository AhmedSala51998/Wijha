{{-- @preserve-markup --}}
<section class="box admin-airline-editor">
    <div class="admin-airline-section-heading">
        <span class="admin-airline-section-icon">{!! $adminToolsService->adminIcon('airline') !!}
        </span>
        <div>
            <h2>إضافة أو تحديث شركة طيران
            </h2>
            <p>أدخل بيانات الشركة وشعارها وحالة إتاحتها للرحلات.
            </p>
        </div>
    </div>
    <form method="post" action="{{ route('admin.action.airline', request()->query()) }}">{!! $adminToolsService->adminTokenForm("airline") !!}
        <input type="hidden" name="airline_enabled_present" value="1">
        <div class="form-grid admin-airline-edit-grid">
