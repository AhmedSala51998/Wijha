{{-- @preserve-markup --}}
</div>
<button class="btn">حفظ أسعار الأمتعة
</button>
@if($id > 0) 
    <button class="btn secondary" name="remove" value="1">استعادة الإعدادات العامة
    </button>
@endif()
</form>
</div>
<div class="box">
    <h2>فئات التذاكر الافتراضية
    </h2>
    <p>تستخدمها الرحلات التي لم تحدد لها فئات خاصة. فئات الرحلة الخاصة تعدّل من صفحة العروض.
    </p>
    <form method="post" action="{{ route('admin.action.pricing', request()->query()) }}">{!! $adminToolsService->adminTokenForm("pricing") !!}
        <input type="hidden" name="pricing_kind" value="fares">
