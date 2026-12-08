{{-- @preserve-markup --}}
<div class="box">
    <h2>إعداد رحلة في يوم محدد
    </h2>
    <p>اترك السعر أو السعة فارغًا لاستخدام قيمة الرحلة الأساسية. إغلاق اليوم يمنع الحجوزات الجديدة ويحافظ 
        على الطلبات الحالية.
    </p>
    <form method="post" action="{{ route('admin.action.schedule', request()->query()) }}">{!! $adminToolsService->adminTokenForm("schedule") !!}
        <div class="form-grid">
            <label>الرحلة
                <select name="offer_id">
